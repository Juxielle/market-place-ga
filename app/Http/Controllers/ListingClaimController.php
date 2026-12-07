<?php

namespace App\Http\Controllers;

use App\Models\CollectionRecord;
use App\Models\Listing;
use App\Models\ListingClaim;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ListingClaimController extends Controller
{
    public function store(Request $request, Listing $listing)
    {
        $record = $listing->collectionRecord()->firstOrFail();

        DB::transaction(function () use ($record, $request) {
            $record = CollectionRecord::lockForUpdate()->findOrFail($record->id);
            $listing = Listing::lockForUpdate()->findOrFail($record->listing_id);
            abort_if($record->collector_id === $request->user()->id, 403);
            abort_unless($record->status === 'published' && $listing->owner_id === null
                && Listing::visible()->whereKey($listing->id)->exists(), 409);
            $record->claims()->firstOrCreate(['claimant_id' => $request->user()->id]);
        });

        return back()->with('status', 'Votre demande est enregistrée. L’équipe doit vérifier votre identité ou votre contrôle du contact d’origine.');
    }

    public function decide(Request $request, CollectionRecord $record, ListingClaim $claim)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'verification_reference' => ['required', 'string', 'max:500'],
            'identity_verified' => ['required_if:decision,approved', 'accepted'],
        ]);
        abort_if(in_array($request->user()->id, [$record->collector_id, $claim->claimant_id], true), 403);

        DB::transaction(function () use ($request, $record, $claim, $data) {
            $record = CollectionRecord::lockForUpdate()->findOrFail($record->id);
            $listing = Listing::lockForUpdate()->findOrFail($record->listing_id);
            $claim = $record->claims()->lockForUpdate()->findOrFail($claim->id);
            abort_unless($record->status === 'published' && $listing->owner_id === null && $claim->status === 'pending', 409);

            $claim->forceFill([
                'status' => $data['decision'],
                'reviewer_id' => $request->user()->id,
                'verification_reference' => $data['verification_reference'],
            ])->save();

            if ($data['decision'] === 'approved') {
                abort_unless(User::findOrFail($claim->claimant_id)->hasVerifiedEmail(), 409);
                $listing->forceFill(['owner_id' => $claim->claimant_id])->save();
                $record->claims()->where('status', 'pending')->update(['status' => 'superseded', 'reviewer_id' => $request->user()->id]);
            }
        });

        return back()->with('status', 'Décision enregistrée.');
    }
}
