<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveContactRequest;
use App\Models\Listing;
use App\Models\ListingContact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ListingContactController extends Controller
{
    public function show(Listing $listing)
    {
        Gate::authorize('update', $listing);

        return response()->view('owner.listings.contact', [
            'listing' => $listing,
            'contact' => ListingContact::find($listing->id),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(SaveContactRequest $request, Listing $listing)
    {
        DB::transaction(function () use ($request, $listing) {
            $current = Listing::lockForUpdate()->findOrFail($listing->id);
            Gate::authorize('update', $current);

            ListingContact::updateOrCreate(['listing_id' => $current->id], [
                'authorized_by' => $request->user()->id,
                'whatsapp_number' => $request->validated('whatsapp_number'),
                'consented_at' => now(),
            ]);
        });

        return back()->with('status', 'Contact WhatsApp activé.');
    }

    public function destroy(Listing $listing)
    {
        DB::transaction(function () use ($listing) {
            $current = Listing::lockForUpdate()->findOrFail($listing->id);
            Gate::authorize('update', $current);
            ListingContact::whereKey($current->id)->delete();
        });

        return back()->with('status', 'Contact WhatsApp désactivé.');
    }

    public function redirect(Request $request, Listing $listing)
    {
        $destination = DB::transaction(function () use ($listing) {
            $public = Listing::visible()->lockForUpdate()->findOrFail($listing->id);
            $contact = ListingContact::whereKey($public->id)->where('authorized_by', $public->owner_id)->firstOrFail();

            DB::table('contact_events')->insert(['listing_id' => $public->id, 'channel' => 'whatsapp']);

            return 'https://wa.me/'.substr($contact->whatsapp_number, 1).'?'.http_build_query(
                ['text' => 'Bonjour, je vous contacte au sujet de l’annonce '.$public->reference.'.'],
                encoding_type: PHP_QUERY_RFC3986,
            );
        });

        $headers = ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer'];
        if (in_array('text/html', $request->getAcceptableContentTypes(), true)) {
            return response()->view('components.external-link', [
                'title' => 'Ouvrir WhatsApp',
                'destination' => $destination,
                'back' => route('catalog.show', $listing->reference),
            ], headers: $headers);
        }

        return redirect()->away($destination, 303, $headers);
    }
}
