<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveListingRequest;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingContact;
use App\Models\Location;
use App\Services\SaveListing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OwnerListingController extends Controller
{
    public function index(Request $request)
    {
        $listings = Listing::where('owner_id', $request->user()->id)
            ->addSelect([
                'favorites_count' => DB::table('favorites')->selectRaw('COUNT(*)')->whereColumn('listing_id', 'listings.id'),
                'contacts_count' => DB::table('contact_events')->selectRaw('COUNT(*)')->whereColumn('listing_id', 'listings.id')->where('channel', 'whatsapp'),
                'conversations_count' => DB::table('conversations')->selectRaw('COUNT(*)')->whereColumn('listing_id', 'listings.id')->whereColumn('seller_id', 'listings.owner_id'),
            ])->withExists(['collectionRecord as withdrawn' => fn ($query) => $query->where('status', 'withdrawn')])
            ->with('cover')
            ->latest('updated_at')->orderByDesc('id')->paginate(20);

        return view('owner.listings.index', [
            'listings' => $listings,
            'promotableIds' => Listing::visible()->whereKey($listings->modelKeys())->pluck('id'),
        ]);
    }

    public function create()
    {
        return $this->form(new Listing);
    }

    public function store(SaveListingRequest $request, SaveListing $save)
    {
        $listing = $save->handle($request->user(), $request->validated());

        return redirect()->route('owner.listings.edit', $listing->reference)->with('status', 'Annonce enregistrée.');
    }

    public function edit(Listing $listing)
    {
        Gate::authorize('update', $listing);

        return $this->form($listing->load(['images', 'values']));
    }

    public function update(SaveListingRequest $request, Listing $listing, SaveListing $save)
    {
        $save->handle($request->user(), $request->validated(), $listing);

        return back()->with('status', 'Annonce enregistrée.');
    }

    public function archive(Listing $listing)
    {
        DB::transaction(function () use ($listing) {
            $listing = Listing::lockForUpdate()->findOrFail($listing->id);
            Gate::authorize('archive', $listing);
            $listing->status = 'archived';
            $listing->save();
        });

        return redirect()->route('owner.listings.index')->with('status', 'Annonce archivée.');
    }

    public function form(Listing $listing, bool $collecting = false)
    {
        return view('owner.listings.form', [
            'listing' => $listing,
            'collecting' => $collecting,
            'whatsappNumber' => $listing->exists
                ? ListingContact::whereKey($listing->id)->where('authorized_by', $listing->owner_id)->first()?->whatsapp_number
                : null,
            'categoryGroups' => Category::whereNull('parent_id')->where('active', true)
                ->with(['children' => fn ($query) => $query->where('active', true)->whereDoesntHave('children')
                    ->with('definitions')->orderBy('name')])->orderBy('name')->get(),
            'communes' => Location::whereNull('parent_id')->where('country', config('marketplace.country'))
                ->where('active', true)->with(['children' => fn ($query) => $query
                ->where('country', config('marketplace.country'))->where('active', true)->orderBy('name')])
                ->orderBy('name')->get(),
        ]);
    }
}
