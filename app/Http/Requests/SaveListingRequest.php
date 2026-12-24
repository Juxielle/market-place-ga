<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\HouseRental;
use App\Models\Listing;
use App\Models\ListingDetails;
use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class SaveListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $listing = $this->route('listing');

        return $listing ? $this->user()->can('update', $listing) : $this->user()->hasVerifiedEmail();
    }

    public function rules(): array
    {
        $types = array_keys(Listing::TYPES);
        if (! config('marketplace.free_offers')) {
            $types = array_diff($types, ['free']);
        }

        $rules = [
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'description' => ['required', 'string', 'min:20', 'max:10000'],
            'category_id' => ['required', 'integer', function ($attribute, $value, $fail) {
                if (! Category::whereKey($value)->where('active', true)
                    ->whereHas('parent', fn ($query) => $query->whereNull('parent_id')->where('active', true))
                    ->whereDoesntHave('children')->exists()) {
                    $fail('Choisissez une sous-catégorie active.');
                }
            }],
            'location_id' => ['required', 'integer', function ($attribute, $value, $fail) {
                if (! Location::whereKey($value)->where('country', config('marketplace.country'))->where('active', true)
                    ->where(fn ($query) => $query->whereNull('parent_id')
                        ->orWhereHas('parent', fn ($parent) => $parent->where('active', true)->whereNull('parent_id')
                            ->where('country', config('marketplace.country'))))->exists()) {
                    $fail('Choisissez une localisation active.');
                }
            }],
            'transaction_type' => ['required', Rule::in($types)],
            'price' => ['nullable', 'prohibited_if:transaction_type,free', 'integer', 'min:1', 'max:999999999999'],
            'negotiable' => ['nullable', 'boolean', 'prohibited_if:transaction_type,free'],
            'intent' => ['required', Rule::in(['save', 'publish'])],
            'photos' => ['sometimes', 'array', 'max:'.config('marketplace.max_listing_images')],
            'photos.*' => ['bail', 'required', File::types(['jpg', 'jpeg', 'png', 'webp'])->max('4mb'), 'dimensions:max_width=4000,max_height=4000'],
            'remove_images' => ['sometimes', 'array', 'max:'.config('marketplace.max_listing_images')],
            'remove_images.*' => ['required', 'ulid', 'distinct'],
        ];

        $category = Category::find($this->integer('category_id'));
        $definitions = $category?->definitions()->get() ?? collect();
        $transaction = $this->input('transaction_type');
        $profile = $category && is_string($transaction)
            ? ListingDetails::profile($category->slug, $category->parent?->slug, $transaction)
            : null;
        $product = $definitions->firstWhere('code', 'type_produit');
        $kind = $product ? $this->input('attributes.'.$product->id) : null;
        $technical = $category?->slug === 'electronique' && in_array($kind, ListingDetails::TECH, true);
        $codes = ListingDetails::codes($profile, $technical);
        if ($codes !== null) {
            $definitions = $definitions->whereIn('code', $codes);
            $rules['negotiable'] = ['prohibited'];
        }
        $rules['attributes'] = $definitions->isEmpty()
            ? ['nullable', 'array', 'max:0']
            : ['nullable', 'array:'.$definitions->pluck('id')->implode(',')];

        foreach ($definitions as $definition) {
            $valueRules = match ($definition->type) {
                'integer' => ['integer', 'min:0', 'max:1000000000'],
                'choice' => [Rule::in($definition->options ?? [])],
                default => ['string', 'max:200'],
            };
            $rules['attributes.'.$definition->id] = [$definition->required ? 'required' : 'nullable', ...$valueRules];
        }

        if (! $profile) {
            return $rules + ['rental_details' => ['prohibited'], 'rental_contacts' => ['prohibited']];
        }

        if ($profile === 'house') {
            $rules['description'] = ['exclude'];
        }
        $fields = array_merge(...array_values(ListingDetails::groups($profile)));
        $rules['rental_details'] = ['nullable', 'array:'.implode(',', array_keys($fields))];
        foreach ($fields as $key => [$label, $type]) {
            if (($fields[$key][2] ?? null) === 'multiple') {
                $rules["rental_details.$key"] = ['nullable', 'array', 'list', 'max:'.count($type)];
                $rules["rental_details.$key.*"] = ['string', 'distinct', Rule::in($type)];

                continue;
            }
            $rules["rental_details.$key"] = ['nullable', ...(is_array($type) ? [Rule::in($type)] : match ($type) {
                'count' => ['integer', 'between:0,999'],
                'money' => ['integer', 'between:0,999999999999'],
                'percent' => ['numeric', 'decimal:0,2', 'between:0,100'],
                default => ['string', 'max:200'],
            })];
        }

        if (isset($fields['district']) && Location::whereKey($this->integer('location_id'))->whereNotNull('parent_id')->exists()) {
            $rules['rental_details.district'] = ['prohibited'];
        }
        if ($profile === 'hire') {
            $rules['rental_details.minimum'][] = 'min:1';
            $rules['rental_details.maximum'][] = 'min:1';
            if ($this->filled('rental_details.minimum')) {
                $rules['rental_details.maximum'][] = 'gte:rental_details.minimum';
            }
        }
        if ($profile === 'product') {
            if ($this->filled('price')) {
                $rules['rental_details.previous_price'][] = 'gt:price';
            }
            $rules['price'][] = 'required_with:rental_details.previous_price';
            if ($product && isset(ListingDetails::PRODUCTS[$category->slug])) {
                $rules['attributes.'.$product->id][] = Rule::in(ListingDetails::PRODUCTS[$category->slug]);
            }
            if (! $technical) {
                $rules['rental_details.ram'] = ['prohibited'];
            }
        }

        $contacts = $profile === 'house' ? ['phone_1', 'phone_2', 'phone_3', 'whatsapp'] : ['phone_1', 'whatsapp'];
        $rules['rental_contacts'] = ['nullable', 'array:'.implode(',', $contacts).',consent'];
        foreach ($contacts as $field) {
            $rules["rental_contacts.$field"] = ['nullable', 'string', HouseRental::PHONE_RULE];
        }
        if ($this->anyFilled(['rental_contacts.phone_1', 'rental_contacts.phone_2', 'rental_contacts.phone_3', 'rental_contacts.whatsapp'])) {
            $rules['rental_contacts.consent'] = ['accepted'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        $labels = [];
        foreach (array_keys(ListingDetails::PRICES) as $profile) {
            foreach (ListingDetails::groups($profile) as $group => $fields) {
                foreach ($fields as $key => [$label]) {
                    $labels["rental_details.$key"] = "$label ($group)";
                }
            }
        }

        return $labels + [
            'rental_contacts.phone_1' => 'téléphone 1',
            'rental_contacts.phone_2' => 'téléphone 2',
            'rental_contacts.phone_3' => 'téléphone 3',
            'rental_contacts.whatsapp' => 'numéro WhatsApp',
            'rental_contacts.consent' => 'autorisation de contact',
        ];
    }
}
