<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchListingsRequest;
use App\Http\Resources\PublicListingResource;
use App\Models\Category;
use App\Models\Location;
use App\Services\ListingSearch;

class PublicCatalogApiController extends Controller
{
    public function index(SearchListingsRequest $request, ListingSearch $search)
    {
        return PublicListingResource::collection($search->query($request->validated())->paginate(16)->withQueryString());
    }

    public function show(string $reference, ListingSearch $search)
    {
        return new PublicListingResource($search->query()->where('reference', $reference)
            ->with(['images', 'values.definition'])->firstOrFail());
    }

    public function categories()
    {
        return ['data' => Category::whereNull('parent_id')->where('active', true)->orderBy('name')
            ->with(['children' => fn ($query) => $query->where('active', true)->orderBy('name')->with('definitions')])
            ->get()->map(fn ($category) => [
                'slug' => $category->slug,
                'name' => $category->name,
                'children' => $category->children->map(fn ($child) => [
                    'slug' => $child->slug,
                    'name' => $child->name,
                    'attributes' => $child->definitions->map->only(['code', 'label', 'type', 'options']),
                ]),
            ])];
    }

    public function locations()
    {
        return ['data' => Location::where('country', config('marketplace.country'))->whereNull('parent_id')
            ->where('active', true)->orderBy('name')->with(['children' => fn ($query) => $query
            ->where('country', config('marketplace.country'))->where('active', true)->orderBy('name')])
            ->get()->map(fn ($location) => [
                'slug' => $location->slug,
                'name' => $location->name,
                'districts' => $location->children->map->only(['slug', 'name']),
            ])];
    }
}
