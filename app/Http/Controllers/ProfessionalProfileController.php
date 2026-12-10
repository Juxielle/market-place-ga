<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Location;
use App\Models\ProfessionalProfile;
use App\Models\User;
use App\Services\ListingPhotoStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class ProfessionalProfileController extends Controller
{
    public function index()
    {
        return view('professionals.index', [
            'profiles' => ProfessionalProfile::visible()->with('location')->orderBy('name')->orderBy('id')->paginate(20),
        ]);
    }

    public function show(ProfessionalProfile $profile)
    {
        abort_if(User::findOrFail($profile->user_id)->suspended_at, 404);

        return view('professionals.show', [
            'profile' => $profile->load('location'),
            'premium' => DB::table('subscriptions')->join('payment_transactions', 'payment_transactions.id', '=', 'subscriptions.payment_transaction_id')
                ->where('subscriptions.user_id', $profile->user_id)->whereNull('revoked_at')->where('starts_at', '<=', now())->where('ends_at', '>', now())
                ->when(app()->environment('production'), fn ($query) => $query->where('provider', '!=', 'sandbox'))->exists(),
            'listings' => Listing::visible()->where('owner_id', $profile->user_id)
                ->with(['category.parent', 'location.parent', 'cover', 'owner.professionalProfile', 'collectionRecord',
                    'images' => fn ($images) => $images->limit(6)])
                ->withExists(['favorites as is_favorite' => fn ($favorites) => $favorites->where('favorites.user_id', auth()->id() ?? 0)])
                ->latest('published_at')->paginate(16),
        ]);
    }

    public function edit(Request $request)
    {
        return view('professionals.edit', [
            'profile' => ProfessionalProfile::where('user_id', $request->user()->id)->first(),
            'locations' => Location::whereNull('parent_id')->where('country', config('marketplace.country'))
                ->where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['required', 'string', 'min:20', 'max:3000'],
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id')
                ->whereNull('parent_id')->where('active', true)->where('country', config('marketplace.country'))],
            'public_email' => ['nullable', 'email', 'max:254'],
        ]);

        $profile = DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $profile = ProfessionalProfile::where('user_id', $user->id)->lockForUpdate()->first() ?? new ProfessionalProfile;
            if (! $profile->exists) {
                $profile->forceFill(['user_id' => $user->id, 'reference' => (string) Str::ulid()]);
            }
            $profile->fill($data + ['public_email' => null]);
            if ($profile->isDirty(['name', 'description', 'location_id', 'public_email'])) {
                $profile->verified_at = null;
            }
            $profile->save();

            return $profile;
        });

        return redirect()->route('professionals.show', $profile->reference)->with('status', 'Vitrine enregistrée.');
    }

    public function logo(ProfessionalProfile $profile, ListingPhotoStore $photos)
    {
        abort_if(! $profile->logo_path || User::findOrFail($profile->user_id)->suspended_at, 404);
        $disk = Storage::disk('local');
        $path = $photos->thumbnail($profile->logo_path);
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, ['Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store']);
    }

    public function saveLogo(Request $request, ListingPhotoStore $photos)
    {
        $data = $request->validate(['logo' => ['required', File::types(['jpg', 'jpeg', 'png', 'webp'])->max('2mb'), 'dimensions:max_width=2000,max_height=2000']]);
        $profile = ProfessionalProfile::where('user_id', $request->user()->id)->firstOrFail();
        $path = $photos->store($data['logo'])['path'];
        try {
            $previous = DB::transaction(function () use ($profile, $path) {
                $profile = ProfessionalProfile::lockForUpdate()->findOrFail($profile->id);
                $previous = $profile->logo_path;
                $profile->forceFill(['logo_path' => $path, 'verified_at' => null])->save();

                return $previous;
            }, 3);
        } catch (\Throwable $exception) {
            $photos->delete($path);
            throw $exception;
        }
        if ($previous) {
            $photos->delete($previous);
        }

        return back()->with('status', 'Logo enregistré.');
    }

    public function review()
    {
        return response()->view('professionals.review', [
            'profiles' => ProfessionalProfile::with('location')->latest('updated_at')->orderByDesc('id')->paginate(20),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function verify(Request $request, ProfessionalProfile $profile)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:verify,revoke'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'revision' => ['required', 'string', 'size:64'],
        ]);
        abort_if($profile->user_id === $request->user()->id, 403);

        DB::transaction(function () use ($request, $profile, $data) {
            $profile = ProfessionalProfile::lockForUpdate()->findOrFail($profile->id);
            abort_unless(hash_equals($profile->revision(), $data['revision']), 409);
            $verified = $data['decision'] === 'verify';
            abort_if($verified === ($profile->verified_at !== null), 409);
            $profile->verified_at = $verified ? now() : null;
            $profile->save();
            DB::table('audit_logs')->insert([
                'actor_id' => $request->user()->id,
                'action' => $verified ? 'professional.verified' : 'professional.revoked',
                'subject_type' => 'professional_profile',
                'subject_id' => $profile->id,
                'details' => json_encode(['reason' => $data['reason']], JSON_THROW_ON_ERROR),
            ]);
        });

        return back()->with('status', 'Décision enregistrée.');
    }
}
