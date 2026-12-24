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

    public function getDescriptionAttribute(?string $value): ?string
    {
        // Older demo records still contain the former seeder's footer.
        $footer = "\n\nExemple fictif. Illustrations générées par IA.";
        if ($value !== null && str_starts_with($this->attributes['title'] ?? '', '[Démo] ') && str_ends_with($value, $footer)) {
            return substr($value, 0, -strlen($footer));
        }

        return $value;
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

    public function isTechnicalProduct(): bool
    {
        $kind = $this->values->firstWhere('definition.code', 'type_produit')?->value;

        return $this->category->slug === 'electronique'
            && in_array(strtolower(trim((string) $kind)), array_map('strtolower', ListingDetails::TECH), true);
    }

    public function detailGroups(): array
    {
        $profile = $this->detailProfile();
        $values = $this->visibleValues();
        $codes = ListingDetails::codes($profile, $this->isTechnicalProduct());
        $labels = ListingDetails::labels($profile ?? '');
        $definitions = $this->category->definitions;
        if ($codes !== null) {
            $definitions = $definitions->whereIn('code', $codes);
        }

        $rows = [];
        foreach ($definitions->sortBy(fn ($field) => $values->has($field->code) ? 0 : 1) as $field) {
            $rows[$this->category->name][$field->code] = [
                $labels[$field->code] ?? $field->label, 'text', $values->get($field->code),
            ];
        }
        if (! $profile) {
            return $rows;
        }

        $groups = ListingDetails::groups($profile);
        $details = $this->rental_details ?? [];
        $priceGroup = $profile === 'house' ? 'Coûts et modalités' : array_key_first($groups);
        $groups[$priceGroup] = ['price' => [ListingDetails::PRICES[$profile], 'text']] + $groups[$priceGroup];
        $details['price'] = $this->priceLabel();

        $groups['Adresse publique'] = ['city' => ['Ville', 'text']] + $groups['Adresse publique'];
        $details['city'] = ($this->location->parent ?? $this->location)->name;
        if ($this->location->parent) {
            $details['district'] = $this->location->name;
        }

        // Older listings stored these values as category attributes.
        if ($profile === 'service' && blank($details['services'] ?? null)) {
            $details['services'] = $this->values->firstWhere('definition.code', 'type_prestation')?->value;
        }
        if (in_array($profile, ['vehicle', 'hire'], true) && blank($details['categories'] ?? null)) {
            $details['categories'] = $this->values->first(fn ($value) => in_array(
                $value->definition->code, ['carrosserie', 'type_moto', 'type_engin'], true
            ))?->value;
        }

        foreach ($groups as $group => $fields) {
            foreach ($fields as $key => [$label, $type]) {
                if ($key === 'ram' && ! $this->isTechnicalProduct()) {
                    continue;
                }
                $value = $details[$key] ?? null;
                $rows[$group][$key] = [$label, $type, $value];
            }
        }

        return $rows;
    }

    public function visibleValues(): \Illuminate\Support\Collection
    {
        $values = $this->values->pluck('value', 'definition.code');
        $codes = ListingDetails::codes($this->detailProfile(), $this->isTechnicalProduct());

        return $codes === null ? $values : $values->only($codes);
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
