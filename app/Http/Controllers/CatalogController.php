<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchListingsRequest;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingContact;
use App\Models\Location;
use App\Services\Advertising;
use App\Services\ListingPhotoStore;
use App\Services\ListingSearch;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class CatalogController extends Controller
{
    public function home(ListingSearch $search, Advertising $advertising)
    {
        $sponsored = $search->query()->whereExists(fn ($query) => $query->selectRaw('1')->from('listing_promotions')
            ->join('payment_transactions', 'payment_transactions.id', '=', 'listing_promotions.payment_transaction_id')
            ->whereColumn('listing_promotions.listing_id', 'listings.id')->whereColumn('payment_transactions.user_id', 'listings.owner_id')
            ->whereNull('revoked_at')->where('starts_at', '<=', now())->where('ends_at', '>', now())
            ->when(app()->environment('production'), fn ($query) => $query->where('provider', '!=', 'sandbox')))->limit(4)->get();

        return view('home', [
            'sponsored' => $sponsored,
            'advertisement' => $advertising->impression(),
            'categories' => Category::whereNull('parent_id')->where('active', true)->orderBy('id')
                ->with(['children' => fn ($query) => $query->where('active', true)])->get(),
            'communes' => Location::whereNull('parent_id')->where('country', config('marketplace.country'))
                ->where('active', true)->orderBy('name')->get(),
            'listings' => $search->query()->limit(8)->get(),
        ]);
    }

    public function index(SearchListingsRequest $request, ListingSearch $search)
    {
        $filters = $request->validated();
        $groups = Category::whereNull('parent_id')->where('active', true)->orderBy('name')
            ->with(['children' => fn ($query) => $query->where('active', true)->orderBy('name')->with('definitions')])->get();
        $communes = Location::whereNull('parent_id')->where('country', config('marketplace.country'))->where('active', true)
            ->orderBy('name')->with(['children' => fn ($query) => $query->where('active', true)
            ->where('country', config('marketplace.country'))->orderBy('name')])->get();

        return view('catalog.index', [
            'category' => null, 'children' => collect(),
            'listings' => $search->query($filters)->paginate(16)->withQueryString(),
            'filters' => $filters, 'groups' => $groups, 'communes' => $communes,
        ]);
    }

    public function category(Category $category, ListingSearch $search)
    {
        $category->load('parent');
        abort_unless($category->active && (! $category->parent || $category->parent->active), 404);

        return view('catalog.index', [
            'category' => $category,
            'children' => $category->children()->where('active', true)->orderBy('name')->get(),
            'listings' => $search->query(['category' => $category->slug])->paginate(16),
            'filters' => ['category' => $category->slug],
            'groups' => Category::whereNull('parent_id')->where('active', true)->orderBy('name')
                ->with(['children' => fn ($query) => $query->where('active', true)->orderBy('name')->with('definitions')])->get(),
            'communes' => Location::whereNull('parent_id')->where('country', config('marketplace.country'))->where('active', true)
                ->orderBy('name')->with(['children' => fn ($query) => $query->where('active', true)
                ->where('country', config('marketplace.country'))->orderBy('name')])->get(),
        ]);
    }

    public function show(string $reference, ListingSearch $search)
    {
        $listing = Listing::visible()->where('reference', $reference)
            ->with(['category.parent', 'category.definitions', 'location.parent', 'images', 'values.definition',
                'owner.professionalProfile', 'collectionRecord'])
            ->withExists(['favorites as is_favorite' => fn ($favorites) => $favorites->where('favorites.user_id', auth()->id() ?? 0)])
            ->firstOrFail();
        $viewer = auth()->user();

        return response()->view('catalog.show', [
            'listing' => $listing,
            'similar' => $search->query(['category' => $listing->category->slug])
                ->where('listings.id', '!=', $listing->id)->limit(3)->get(),
            'claimable' => $listing->owner_id === null && $viewer?->id !== $listing->creator_id
                && $listing->collectionRecord()->where('status', 'published')->exists(),
            'favorite' => (bool) $listing->is_favorite,
            'whatsapp' => ListingContact::whereKey($listing->id)->where('authorized_by', $listing->owner_id)->exists(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function photo(Listing $listing, string $image, string $size, ListingPhotoStore $photos)
    {
        if (! Gate::allows('update', $listing)) {
            abort_unless(Listing::visible()->whereKey($listing->id)->exists(), 404);
        }

        $image = $listing->images()->where('reference', $image)->firstOrFail();
        $disk = Storage::disk('local');
        $path = $size === 'thumb' ? $photos->thumbnail($image->path) : $image->path;
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
