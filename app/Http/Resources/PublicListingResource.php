<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicListingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,
            'title' => $this->title,
            'description' => $this->whenLoaded('values', fn () => $this->description),
            'transaction' => $this->transaction_type,
            'category' => ['slug' => $this->category->slug, 'name' => $this->category->name],
            'location' => [
                'commune' => ($this->location->parent ?? $this->location)->slug,
                'district' => $this->location->parent ? $this->location->slug : null,
                'name' => $this->location->displayName(),
            ],
            'price' => $this->price,
            'currency' => $this->currency,
            'negotiable' => $this->negotiable,
            'published_at' => $this->published_at->toIso8601String(),
            'url' => route('catalog.show', $this->reference),
            'cover' => $this->cover ? route('catalog.photo', [$this->reference, $this->cover->reference, 'thumb']) : null,
            'photos' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image) => [
                'thumbnail' => route('catalog.photo', [$this->reference, $image->reference, 'thumb']),
                'url' => route('catalog.photo', [$this->reference, $image->reference, 'display']),
            ])),
            'attributes' => $this->whenLoaded('values', fn () => $this->values->mapWithKeys(fn ($value) => [
                $value->definition->code => $value->value,
            ])),
        ];
    }
}
