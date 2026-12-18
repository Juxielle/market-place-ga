<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

#[Fillable(['title', 'description', 'category_id', 'location_id', 'transaction_type', 'price', 'negotiable'])]
#[Hidden(['rental_phones'])]
class Listing extends Model
{
    public const TYPES = [
        'sale' => 'Vente', 'rental' => 'Location', 'service' => 'Service',
        'wanted' => 'Recherche', 'free' => 'Don ou offre gratuite',
    ];

    public const STATUSES = ['draft' => 'Brouillon', 'published' => 'Publiée', 'archived' => 'Archivée'];

    protected function casts(): array
    {
        return [
            'negotiable' => 'boolean',
            'price' => 'integer',
            'rental_details' => 'array',
            'rental_phones' => 'encrypted:array',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_verified_at' => 'datetime',
        ];
    }

    public function collectionRecord(): HasOne
    {
        return $this->hasOne(CollectionRecord::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)->orderBy('position')->orderBy('id');
    }

    public function cover(): HasOne
    {
        return $this->hasOne(ListingImage::class)->ofMany(['position' => 'min', 'id' => 'min']);
    }

    public function values(): HasMany
    {
        return $this->hasMany(ListingAttribute::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', 'published')->whereNull('moderated_at')
            ->whereNotIn(DB::raw('COALESCE(listings.owner_id, listings.creator_id)'), fn ($users) => $users->select('id')->from('users')->whereNotNull('suspended_at'))
            ->where(fn (Builder $query) => $query->whereDoesntHave('collectionRecord')
                ->orWhereHas('collectionRecord', fn (Builder $record) => $record->where('status', 'published')->whereHas('authorization')))
            ->where('published_at', '<=', now())
            ->where('expires_at', '>', now())
            ->whereHas('category', fn (Builder $category) => $category->where('active', true)
                ->whereHas('parent', fn (Builder $parent) => $parent->where('active', true)))
            ->whereHas('location', fn (Builder $location) => $location->where('active', true)
                ->where(fn (Builder $query) => $query->whereNull('parent_id')
                    ->orWhereHas('parent', fn (Builder $parent) => $parent->where('active', true))));
    }

    public function priceLabel(): string
    {
        return match (true) {
            $this->transaction_type === 'free' => 'Gratuit',
            $this->price === null => 'Prix sur demande',
            default => number_format($this->price, 0, ',', ' ').' '.($this->currency === 'XAF' ? 'FCFA' : $this->currency),
        };
    }

    public function detailProfile(): ?string
    {
        return ListingDetails::profile($this->category->slug, $this->category->parent?->slug, $this->transaction_type);
    }

    public function isHouseRental(): bool
    {
        return $this->transaction_type === 'rental' && $this->category->slug === HouseRental::CATEGORY;
    }
}
