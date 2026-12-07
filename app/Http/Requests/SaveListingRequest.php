<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\Listing;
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

        $definitions = Category::find($this->integer('category_id'))?->definitions()->get() ?? collect();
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

        return $rules;
    }
}
