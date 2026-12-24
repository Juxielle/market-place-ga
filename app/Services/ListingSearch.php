<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ListingDetails;
use Illuminate\Database\Eloquent\Builder;

class ListingSearch
{
    public function query(array $filters = []): Builder
    {
        $query = Listing::visible()->with([
            'category.parent', 'location.parent', 'cover', 'owner.professionalProfile', 'collectionRecord', 'values.definition',
            'images' => fn ($images) => $images->limit(6),
        ]);

        if ($user = auth()->user()) {
            $query->withExists(['favorites as is_favorite' => fn ($favorites) => $favorites->where('favorites.user_id', $user->id)]);
        }
        if (! empty($filters['category'])) {
            $query->whereHas('category', fn (Builder $category) => $category
                ->where(fn (Builder $match) => $match->where('slug', $filters['category'])
                    ->orWhereHas('parent', fn (Builder $parent) => $parent->where('slug', $filters['category']))));
        }

        if (! empty($filters['district'])) {
            $query->whereHas('location', fn (Builder $location) => $location
                ->where('country', config('marketplace.country'))->where('slug', $filters['district']));
        } elseif (! empty($filters['commune'])) {
            $query->whereHas('location', fn (Builder $location) => $location->where('country', config('marketplace.country'))
                ->where(fn (Builder $match) => $match->where('slug', $filters['commune'])
                    ->orWhereHas('parent', fn (Builder $parent) => $parent->where('slug', $filters['commune']))));
        }

        if (! empty($filters['transaction'])) {
            $query->where('transaction_type', $filters['transaction']);
        }
        $sort = $filters['sort'] ?? (! empty($filters['q']) ? 'relevance' : 'recent');
        if (isset($filters['currency']) || isset($filters['min_price']) || isset($filters['max_price']) || str_starts_with($sort, 'price_')) {
            $query->where('currency', $filters['currency'] ?? config('marketplace.currency'));
        }
        if (isset($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }
        if (isset($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }
        $attributes = array_filter($filters['attributes'] ?? [], fn ($value) => filled($value));
        if (($filters['category'] ?? null) === 'electronique' && array_intersect(array_keys($attributes), ListingDetails::TECH_FIELDS)) {
            // Older listings may still have technical values for non-technical products.
            $query->where(fn (Builder $offers) => $offers->where('transaction_type', '!=', 'sale')
                ->orWhereHas('values', fn (Builder $attribute) => $attribute
                    ->whereHas('definition', fn (Builder $definition) => $definition->where('code', 'type_produit'))
                    ->whereIn('value', ListingDetails::TECH)));
        }
        foreach ($attributes as $code => $value) {
            $query->whereHas('values', fn (Builder $attribute) => $attribute
                ->whereHas('definition', fn (Builder $definition) => $definition->where('code', $code))
                ->where('value', $value));
        }

        $term = trim($filters['q'] ?? '');
        if ($term !== '' && preg_match('/[\pL\pN]{3}/u', $term)) {
            $match = 'MATCH(listings.title, listings.description) AGAINST (? IN NATURAL LANGUAGE MODE)';
            $query->whereRaw($match.' > 0', [$term]);
            if ($sort === 'relevance') {
                $query->orderByRaw($match.' DESC', [$term]);
            }
        } elseif ($term !== '') {
            $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->whereRaw("listings.title LIKE ? ESCAPE '!'", [$pattern]);
        }

        if (str_starts_with($sort, 'price_')) {
            $query->orderByRaw('listings.price IS NULL')->orderBy('price', $sort === 'price_asc' ? 'asc' : 'desc');
        }

        return $query->orderByDesc('published_at')->orderByDesc('id');
    }
}
