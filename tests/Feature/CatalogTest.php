<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Location;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_owner_can_draft_publish_update_and_archive_an_announcement_with_photos(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $this->actingAs($owner)->get(route('owner.listings.create'))->assertOk()->assertSee('Surface');
        $this->post(route('owner.listings.store'), $this->listingData() + [
            'intent' => 'save',
            'photos' => [UploadedFile::fake()->image('photo.jpg', 600, 400)],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $listing = Listing::firstOrFail();
        $image = $listing->images()->firstOrFail();
        $photo = route('catalog.photo', [$listing->reference, $image->reference, 'thumb']);
        Storage::disk('local')->assertExists($image->path);
        Storage::disk('local')->assertExists(str_replace('-display.webp', '-thumb.webp', $image->path));
        $this->assertSame($owner->id, $listing->creator_id);
        $this->assertSame($owner->id, $listing->owner_id);
        $this->get(route('owner.listings.index'))->assertOk()->assertSee($listing->title)->assertSee('Clics WhatsApp')->assertSee('Conversations');
        $this->get($photo)->assertOk();

        $this->post(route('logout'));
        $this->get(route('catalog.show', $listing->reference))->assertNotFound();
        $this->get($photo)->assertNotFound();
        $this->get(route('catalog.index'))->assertDontSee($listing->title);

        $this->actingAs($owner)->patch(route('owner.listings.update', $listing->reference), $this->listingData() + ['intent' => 'publish'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNotNull($listing->fresh()->expires_at);

        $this->post(route('logout'));
        $this->get(route('catalog.show', $listing->reference))->assertOk()->assertSee('Surface (m²)')->assertSee('180 000 FCFA');
        $this->get(route('catalog.category', 'immobilier'))->assertOk()->assertSee($listing->title);
        $this->get(route('catalog.category', 'appartements'))->assertOk()->assertSee($listing->title);
        $this->get(route('catalog.category', 'mobilier'))->assertOk()->assertDontSee($listing->title);
        $this->get($photo)->assertOk()->assertHeader('Content-Type', 'image/webp');

        $this->actingAs($owner)->patch(route('owner.listings.update', $listing->reference), array_replace($this->listingData(), [
            'title' => 'Appartement de recette modifié',
            'intent' => 'save',
            'remove_images' => [$image->reference],
        ]))->assertSessionHasNoErrors()->assertRedirect();
        Storage::disk('local')->assertMissing($image->path);
        $this->get($photo)->assertNotFound();
        $this->get(route('catalog.show', $listing->reference))->assertOk()->assertSee('Appartement de recette modifié');

        $this->post(route('owner.listings.archive', $listing->reference))->assertRedirect(route('owner.listings.index'));
        $this->get(route('catalog.show', $listing->reference))->assertNotFound();
    }

    public function test_unauthorized_changes_and_invalid_catalog_inputs_are_rejected(): void
    {
        $owner = User::factory()->create();
        $this->post(route('owner.listings.store'), [])->assertRedirect(route('login'));

        $this->actingAs($owner)->post(route('owner.listings.store'), array_replace($this->listingData(), [
            'category_id' => Category::where('slug', 'immobilier')->value('id'),
            'intent' => 'publish',
            'transaction_type' => 'free',
        ]))->assertSessionHasErrors(['category_id', 'transaction_type']);

        $this->post(route('owner.listings.store'), array_replace($this->listingData(), [
            'attributes' => [999999 => 100],
            'intent' => 'publish',
            'photos' => [UploadedFile::fake()->create('p.jpg', 4, 'application/pdf')],
        ]))->assertSessionHasErrors(['attributes', 'photos.0']);

        $this->post(route('owner.listings.store'), $this->listingData() + ['intent' => 'publish'])->assertSessionHasNoErrors();
        $listing = Listing::firstOrFail();
        $this->actingAs(User::factory()->create())->get(route('owner.listings.edit', $listing->reference))->assertForbidden();
        $this->patch(route('owner.listings.update', $listing->reference), $this->listingData() + ['intent' => 'save'])->assertForbidden();
        $this->post(route('owner.listings.archive', $listing->reference))->assertForbidden();
    }

    public function test_expired_announcements_are_hidden_from_the_public_catalog(): void
    {
        $this->actingAs(User::factory()->create())->post(route('owner.listings.store'), $this->listingData() + ['intent' => 'publish'])
            ->assertSessionHasNoErrors();
        $listing = Listing::firstOrFail();
        $listing->forceFill(['expires_at' => now()->subSecond()])->save();

        $this->get(route('catalog.show', $listing->reference))->assertNotFound();
        $this->get(route('home'))->assertDontSee($listing->title);
    }

    private function listingData(): array
    {
        $category = Category::where('slug', 'appartements')->firstOrFail();

        return [
            'title' => 'Appartement de recette',
            'description' => 'Annonce fictive utilisée pour la recette du catalogue.',
            'category_id' => $category->id,
            'location_id' => Location::where('slug', 'libreville')->value('id'),
            'transaction_type' => 'rental',
            'price' => 180000,
            'attributes' => [$category->definitions()->firstOrFail()->id => 42],
        ];
    }
}
