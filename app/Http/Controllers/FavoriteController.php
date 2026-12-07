<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\ListingSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FavoriteController extends Controller
{
    public function index(Request $request, ListingSearch $search)
    {
        $listings = $search->query()->whereIn('listings.id', DB::table('favorites')->select('listing_id')
            ->where('user_id', $request->user()->id))->paginate(16);

        return view('account.favorites', ['listings' => $listings]);
    }

    public function store(Request $request, Listing $listing)
    {
        DB::transaction(function () use ($request, $listing) {
            $public = Listing::visible()->lockForUpdate()->findOrFail($listing->id);
            DB::table('favorites')->insertOrIgnore(['user_id' => $request->user()->id, 'listing_id' => $public->id]);
        });

        return back()->with('status', 'Annonce ajoutée aux favoris.');
    }

    public function destroy(Request $request, Listing $listing)
    {
        DB::table('favorites')->where('user_id', $request->user()->id)->where('listing_id', $listing->id)->delete();

        return back()->with('status', 'Annonce retirée des favoris.');
    }
}
