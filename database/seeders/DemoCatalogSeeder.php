<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Location;
use App\Models\User;
use App\Services\ListingPhotoStore;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DemoCatalogSeeder extends Seeder
{
    public function run(ListingPhotoStore $photos): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Le catalogue de démonstration est réservé aux environnements local et testing.');
        }

        $examples = require __DIR__.'/data/demo-listings.php';
        $directory = __DIR__.'/assets/demo-listings/';
        foreach ($examples as [$assets]) {
            if (count((array) $assets) > config('marketplace.max_listing_images')) {
                throw new RuntimeException('Trop de photos pour une annonce de démonstration.');
            }
            foreach ((array) $assets as $asset) {
                if (! is_file($directory.$asset.'.webp')) {
                    throw new RuntimeException('Visuel de démonstration absent : '.$asset);
                }
            }
        }

        $this->call(CatalogSeeder::class);

        $creator = User::firstOrCreate(
            ['email' => 'catalogue-demo@example.invalid'],
            ['name' => 'Compte fictif de démonstration', 'password' => Str::random(48)],
        );
        $locations = Location::where('country', 'GA')->get()->keyBy('slug');
        $categories = Category::with('definitions')->whereNotNull('parent_id')->get()->keyBy('slug');

        foreach ($examples as $position => $example) {
            [$assets, $category, $location, $type, $title, $price, $description, $attributes] = $example;
            $rental = $example[8] ?? [];
            $listing = Listing::firstOrNew(['creator_id' => $creator->id, 'title' => '[Démo] '.$title]);
            $positions = $listing->exists ? $listing->images()->pluck('position') : collect();
            $images = [];
            try {
                foreach ((array) $assets as $index => $asset) {
                    if ($positions->contains($index + 1) || $positions->count() + count($images) >= config('marketplace.max_listing_images')) {
                        continue;
                    }
                    $file = new UploadedFile($directory.$asset.'.webp', $asset.'.webp', 'image/webp', test: true);
                    $images[] = $photos->store($file) + ['position' => $index + 1];
                }

                DB::transaction(function () use ($listing, $category, $location, $type, $price, $description, $attributes, $rental, $categories, $locations, $position, $images) {
                    $definition = $categories->get($category);
                    $listing->forceFill([
                        'reference' => $listing->reference ?? (string) Str::ulid(),
                        'owner_id' => null,
                        'category_id' => $definition->id,
                        'location_id' => $locations->get($location)->id,
                        'description' => $description."\n\nExemple fictif. Illustrations générées par IA.",
                        'transaction_type' => $type,
                        'price' => $price,
                        'rental_details' => $rental['details'] ?? null,
                        'rental_phones' => $rental['contacts'] ?? null,
                        'currency' => config('marketplace.currency'),
                        'status' => 'published',
                        'published_at' => now()->subMinutes($position * 17),
                        'expires_at' => now()->addDays(config('marketplace.listing_lifetime_days')),
                    ])->save();

                    foreach ($definition->definitions as $attribute) {
                        if (isset($attributes[$attribute->code])) {
                            $listing->values()->updateOrCreate(
                                ['category_attribute_id' => $attribute->id],
                                ['value' => (string) $attributes[$attribute->code]],
                            );
                        }
                    }

                    $listing->images()->createMany($images);
                });
            } catch (Throwable $exception) {
                foreach ($images as $image) {
                    $photos->delete($image['path']);
                }
                throw $exception;
            }
        }
    }
}
