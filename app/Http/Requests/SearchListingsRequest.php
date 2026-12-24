<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingDetails;
use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SearchListingsRequest extends FormRequest
{
    protected $redirectRoute = 'catalog.index';

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'commune' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'transaction' => ['nullable', Rule::in(array_keys(Listing::TYPES))],
            'min_price' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'currency' => ['nullable', Rule::in([config('marketplace.currency')])],
            'sort' => ['nullable', Rule::in(['recent', 'price_asc', 'price_desc', 'relevance'])],
            'attributes' => ['nullable', 'array', 'max:50'],
            'attributes.*' => ['nullable', 'string', 'max:200'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->sometimes('max_price', 'gte:min_price', fn ($input) => $input->min_price !== null && $input->min_price !== '');
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $location = Location::where('country', config('marketplace.country'))->where('active', true);
            $commune = $this->filled('commune')
                ? (clone $location)->whereNull('parent_id')->where('slug', $this->input('commune'))->first()
                : null;
            if ($this->filled('commune') && ! $commune) {
                $validator->errors()->add('commune', 'Choisissez une commune active.');
            }

            if ($this->filled('district') && (! $commune || ! (clone $location)->where('parent_id', $commune->id)
                ->where('slug', $this->input('district'))->exists())) {
                $validator->errors()->add('district', 'Choisissez un quartier de la commune sélectionnée.');
            }

            $category = $this->filled('category')
                ? Category::where('slug', $this->input('category'))->where('active', true)
                    ->where(fn ($query) => $query->whereNull('parent_id')
                        ->orWhereHas('parent', fn ($parent) => $parent->where('active', true)))->first()
                : null;
            if ($this->filled('category') && ! $category) {
                $validator->errors()->add('category', 'Choisissez une catégorie active.');
            }

            $attributes = array_filter($this->input('attributes') ?? [], fn ($value) => $value !== null && $value !== '');
            if ($attributes === []) {
                return;
            }

            $definitions = $category?->definitions()->get()->keyBy('code') ?? collect();
            $profile = $category ? ListingDetails::filterProfile($category->slug, $category->parent?->slug, $this->input('transaction')) : null;
            $technical = $category?->slug === 'electronique' && (! isset($attributes['type_produit']) || in_array($attributes['type_produit'], ListingDetails::TECH, true));
            $codes = ListingDetails::codes($profile, $technical);
            if ($codes !== null) {
                $definitions = $definitions->whereIn('code', $codes);
            }
            foreach ($attributes as $code => $value) {
                $definition = $definitions->get($code);
                if (! $definition || ($definition->type === 'integer' && ! preg_match('/^\d{1,10}$/D', $value))
                    || ($definition->type === 'choice' && ! in_array($value, $definition->options ?? [], true))) {
                    $validator->errors()->add('attributes.'.$code, 'Filtre de caractéristique invalide pour cette catégorie.');
                }
            }
        });
    }
}
