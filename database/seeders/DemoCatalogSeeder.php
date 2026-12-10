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
        foreach ($examples as [$asset]) {
            if (! is_file(__DIR__.'/assets/demo-listings/'.$asset.'.webp')) {
                throw new RuntimeException('Visuel de démonstration absent : '.$asset);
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
            [$asset, $category, $location, $type, $title, $price, $description, $attributes] = $example;
            $rental = $example[8] ?? [];
            $listing = Listing::firstOrNew(['creator_id' => $creator->id, 'title' => '[Démo] '.$title]);
            $image = null;
            if (! $listing->exists || ! $listing->images()->exists()) {
                $file = new UploadedFile(__DIR__.'/assets/demo-listings/'.$asset.'.webp', $asset.'.webp', 'image/webp', test: true);
                $image = $photos->store($file);
            }

            try {
                DB::transaction(function () use ($listing, $category, $location, $type, $price, $description, $attributes, $rental, $categories, $locations, $position, $image) {
                    $definition = $categories->get($category);
                    $listing->forceFill([
                        'reference' => $listing->reference ?? (string) Str::ulid(),
                        'owner_id' => null,
                        'category_id' => $definition->id,
                        'location_id' => $locations->get($location)->id,
                        'description' => $description."\n\nExemple fictif illustré par une image générée.",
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

                    if ($image) {
                        $listing->images()->create($image + ['position' => 1]);
                    }
                });
            } catch (Throwable $exception) {
                if ($image) {
                    $photos->delete($image['path']);
                }
                throw $exception;
            }
        }
    }
}
