<?php

namespace App\Http\Controllers;

use App\Http\Requests\CollectListingRequest;
use App\Models\CollectionRecord;
use App\Models\Listing;
use App\Services\SaveListing;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CollectionController extends Controller
{
    public function index(Request $request)
    {
        $reviews = $request->user()->can('review-collection');

        $records = CollectionRecord::query()
            ->when(! $reviews, fn ($query) => $query->where('collector_id', $request->user()->id));
        $total = (clone $records)->count();
        $authorized = (clone $records)->whereHas('authorization')->count();
        $published = (clone $records)->where('status', 'published');
        $expiring = (clone $published)->whereHas('listing', fn ($query) => $query->where('expires_at', '<=', now()->addDays(config('marketplace.collection_reminder_days'))));
        $expired = (clone $published)->whereHas('listing', fn ($query) => $query->where('expires_at', '<=', now()))->count();

        return view('collection.index', [
            'duplicateBatches' => DB::table('collection_import_duplicates')->join('users', 'users.id', '=', 'collector_id')
                ->when(! $reviews, fn ($query) => $query->where('collector_id', $request->user()->id))
                ->orderByDesc('collection_import_duplicates.id')->limit(20)
                ->get(['lines', 'users.name as collector', 'collection_import_duplicates.created_at']),
            'reviews' => $reviews,
            'records' => (clone $records)->with('listing')->latest('id')->paginate(20),
            'total' => $total,
            'rate' => $total ? round(100 * $authorized / $total) : null,
            'expired' => $expired,
            'published' => $published->count() - $expired,
            'due' => $expiring->count() - $expired,
            'breakdown' => (clone $records)->join('listings', 'listings.id', '=', 'collection_records.listing_id')
                ->join('categories', 'categories.id', '=', 'listings.category_id')
                ->join('users', 'users.id', '=', 'collection_records.collector_id')
                ->selectRaw('DATE(collection_records.created_at) AS collected_on, collection_records.source, categories.name AS category, users.name AS collector, COUNT(*) AS total')
                ->groupByRaw('DATE(collection_records.created_at), collection_records.source, categories.name, categories.id, users.name, users.id')
                ->orderByDesc('collected_on')->orderByDesc('total')->limit(30)->get(),
        ]);
    }

    public function create(OwnerListingController $form)
    {
        return $form->form(new Listing, collecting: true);
    }

    public function store(CollectListingRequest $request, SaveListing $save)
    {
        $data = $request->validated();
        $collection = Arr::only($data, ['source', 'owner_name', 'owner_contact']);
        $save->handle($request->user(), Arr::except($data, array_keys($collection)), collection: $collection);

        return redirect()->route('collection.index')->with('status', 'Annonce soumise à vérification.');
    }

    public function show(CollectionRecord $record)
    {
        $record->load('listing.images', 'listing.category.definitions', 'listing.category.parent', 'listing.location.parent', 'listing.values.definition', 'authorization', 'claims.claimant');

        return response()->view('collection.review', [
            'record' => $record,
            'hasProof' => $record->authorization !== null && DB::table('owner_authorization_proofs')
                ->where('owner_authorization_id', $record->authorization->id)->exists(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function proof(CollectionRecord $record)
    {
        $authorization = $record->authorization()->firstOrFail();
        $proof = DB::table('owner_authorization_proofs')
            ->where('owner_authorization_id', $authorization->id)->first();
        abort_if($proof === null, 404);

        return response(Crypt::decryptString($proof->contents), 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="autorisation.'.$proof->extension.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function photo(CollectionRecord $record, string $image)
    {
        $photo = $record->listing->images()->where('reference', $image)->firstOrFail();

        $disk = Storage::disk('local');
        abort_unless($disk->exists($photo->path), 404);

        return $disk->response($photo->path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function publish(Request $request, CollectionRecord $record)
    {
        abort_if($record->collector_id === $request->user()->id, 403);
        $data = $request->validate([
            'proof_reference' => ['required', 'string', 'max:500'],
            'proof_file' => ['nullable', 'file', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:2048'],
            'agreed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'channel' => ['required', Rule::in(['field', 'call', 'whatsapp', 'email', 'other'])],
            'text_allowed' => ['accepted'],
            'images_allowed' => [$record->listing->images()->exists() ? 'required' : 'sometimes', 'accepted'],
        ]);

        DB::transaction(function () use ($request, $record, $data) {
            $record = CollectionRecord::lockForUpdate()->findOrFail($record->id);
            abort_unless($record->status === 'pending', 409);
            $listing = Listing::lockForUpdate()->findOrFail($record->listing_id);
            $images = $listing->images()->pluck('reference')->all();
            $authorization = $record->authorization()->create(Arr::only($data, ['proof_reference', 'agreed_on', 'channel']) + [
                'reviewer_id' => $request->user()->id,
                'scope' => ['text' => true, 'media' => $images],
            ]);
            if ($file = $request->file('proof_file')) {
                $extension = match ($file->getMimeType()) {
                    'application/pdf' => 'pdf',
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                };
                DB::table('owner_authorization_proofs')->insert([
                    'owner_authorization_id' => $authorization->id,
                    'extension' => $extension,
                    'contents' => Crypt::encryptString($file->get()),
                ]);
            }
            $record->forceFill(['status' => 'published'])->save();
            $listing->forceFill([
                'status' => 'published',
                'published_at' => now(),
                'last_verified_at' => now(),
                'expires_at' => now()->addDays(config('marketplace.listing_lifetime_days')),
            ])->save();
        });

        return back()->with('status', 'Autorisation vérifiée et annonce publiée.');
    }

    public function confirmAvailability(CollectionRecord $record)
    {
        DB::transaction(function () use ($record) {
            $record = CollectionRecord::lockForUpdate()->findOrFail($record->id);
            abort_unless($record->status === 'published' && $record->authorization()->exists(), 409);
            $listing = Listing::lockForUpdate()->findOrFail($record->listing_id);
            abort_unless($listing->status === 'published' && $listing->owner_id === null, 409);
            $record->forceFill(['availability_reminded_at' => null])->save();
            $listing->forceFill([
                'last_verified_at' => now(),
                'expires_at' => now()->addDays(config('marketplace.listing_lifetime_days')),
            ])->save();
        });

        return back()->with('status', 'Disponibilité reconfirmée.');
    }

    public function close(Request $request, CollectionRecord $record)
    {
        $data = $request->validate(['outcome' => ['required', Rule::in(['sold', 'rented'])]]);
        DB::transaction(function () use ($record, $data) {
            $record = CollectionRecord::lockForUpdate()->findOrFail($record->id);
            abort_unless($record->status === 'published', 409);
            $listing = Listing::lockForUpdate()->findOrFail($record->listing_id);
            abort_unless($listing->owner_id === null && $listing->status === 'published', 409);
            abort_unless((['sale' => 'sold', 'rental' => 'rented'][$listing->transaction_type] ?? null) === $data['outcome'], 422);
            $record->forceFill(['status' => $data['outcome']])->save();
            $listing->forceFill(['status' => 'archived'])->save();
            $record->claims()->where('status', 'pending')->update(['status' => 'superseded']);
        });

        return back()->with('status', 'Annonce clôturée.');
    }

    public function withdraw(CollectionRecord $record)
    {
        DB::transaction(function () use ($record) {
            $record = CollectionRecord::lockForUpdate()->findOrFail($record->id);
            $listing = Listing::lockForUpdate()->findOrFail($record->listing_id);
            abort_if(in_array($record->status, ['sold', 'rented'], true), 409);
            $record->forceFill(['status' => 'withdrawn'])->save();
            $listing->forceFill(['status' => 'archived'])->save();
        });

        return back()->with('status', 'Annonce retirée.');
    }
}
