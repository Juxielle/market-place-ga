<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ListingContact;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveListing
{
    public function __construct(private ListingPhotoStore $photos) {}

    public function handle(User $owner, array $data, ?Listing $listing = null, ?array $collection = null): Listing
    {
        if ($collection !== null) {
            Gate::forUser($owner)->authorize('submit-collection');
            abort_unless($listing === null && $data['intent'] === 'save', 422);
        }

        $stored = [];
        $removed = [];

        try {
            foreach ($data['photos'] ?? [] as $photo) {
                $stored[] = $this->photos->store($photo);
            }

            $result = DB::transaction(function () use ($owner, $data, $listing, $stored, $collection, &$removed) {
                if ($listing) {
                    $listing = Listing::lockForUpdate()->findOrFail($listing->id);
                    Gate::forUser($owner)->authorize('update', $listing);
                } else {
                    $listing = new Listing;
                    $listing->forceFill([
                        'reference' => (string) Str::ulid(),
                        'creator_id' => $owner->id,
                        'owner_id' => $collection === null ? $owner->id : null,
                        'currency' => config('marketplace.currency'),
                        'status' => 'draft',
                    ]);
                }

                $listing->fill(Arr::except($data, ['attributes', 'photos', 'remove_images', 'intent']));
                $listing->price = $data['price'] ?? null;
                $listing->negotiable = (bool) ($data['negotiable'] ?? false);
                // The original rental columns also store the other profiles' structured fields and encrypted phones.
                $profile = $listing->detailProfile();
                if ($profile === 'house') {
                    $listing->description ??= '';
                }
                $previous = $listing->isDirty(['category_id', 'transaction_type']) ? [] : $listing->rental_details;
                $listing->rental_details = $profile
                    ? (array_filter($data['rental_details'] ?? $previous ?? [], fn ($value) => $value !== null) ?: null)
                    : null;
                $contacts = $collection === null && $profile ? ($data['rental_contacts'] ?? null) : null;
                if ($contacts !== null) {
                    $listing->rental_phones = array_filter(Arr::only($contacts, ['phone_1', 'phone_2', 'phone_3'])) ?: null;
                } elseif (! $profile) {
                    $listing->rental_phones = null;
                }
                if ($data['intent'] === 'publish') {
                    if ($listing->status !== 'published' || ! $listing->expires_at?->isFuture()) {
                        $listing->published_at = now();
                        $listing->expires_at = now()->addDays(config('marketplace.listing_lifetime_days'));
                    }
                    $listing->status = 'published';
                    $listing->last_verified_at = now();
                }
                $listing->save();

                if ($contacts !== null) {
                    if ($contacts['whatsapp'] ?? null) {
                        ListingContact::updateOrCreate(['listing_id' => $listing->id], [
                            'authorized_by' => $owner->id,
                            'whatsapp_number' => $contacts['whatsapp'],
                            'consented_at' => now(),
                        ]);
                    } else {
                        ListingContact::whereKey($listing->id)->where('authorized_by', $owner->id)->delete();
                    }
                }

                $listing->values()->delete();
                foreach ($data['attributes'] ?? [] as $definition => $value) {
                    if ($value !== null) {
                        $listing->values()->create(['category_attribute_id' => $definition, 'value' => (string) $value]);
                    }
                }

                $images = $listing->images()->get();
                $remove = $images->whereIn('reference', $data['remove_images'] ?? []);
                if ($remove->count() !== count($data['remove_images'] ?? [])) {
                    throw ValidationException::withMessages(['remove_images' => 'Une photo sélectionnée ne fait pas partie de cette annonce.']);
                }
                if ($images->count() - $remove->count() + count($stored) > config('marketplace.max_listing_images')) {
                    throw ValidationException::withMessages(['photos' => 'La limite de photos par annonce est atteinte.']);
                }

                $removed = $remove->pluck('path')->all();
                $listing->images()->whereIn('id', $remove->modelKeys())->delete();
                $position = (int) $images->max('position');
                foreach ($stored as $photo) {
                    $listing->images()->create($photo + ['position' => ++$position]);
                }

                if ($collection !== null) {
                    $listing->collectionRecord()->create($collection + ['collector_id' => $owner->id]);
                }

                return $listing;
            });
        } catch (Throwable $exception) {
            foreach ($stored as $photo) {
                $this->photos->delete($photo['path']);
            }
            throw $exception;
        }

        foreach ($removed as $path) {
            $this->photos->delete($path);
        }

        return $result;
    }
}
