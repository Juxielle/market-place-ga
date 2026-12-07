<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CollectionRecord;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CollectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_collection_requires_independent_review_and_media_consent(): void
    {
        $this->seed(CatalogSeeder::class);
        Storage::fake('local');
        $collector = User::factory()->create();
        $admin = User::factory()->create();
        $collector->roles()->attach(Role::where('code', 'collector')->value('id'));
        $admin->roles()->attach(Role::where('code', 'admin')->value('id'));
        $data = [
            'title' => 'Meuble de recette collecte',
            'description' => 'Description fictive de ce meuble de démonstration.',
            'category_id' => Category::where('slug', 'mobilier')->value('id'),
            'location_id' => Location::whereNull('parent_id')->firstOrFail()->id,
            'transaction_type' => 'sale',
            'source' => 'website',
            'owner_name' => 'Propriétaire fictif',
            'owner_contact' => 'private@example.test',
        ];

        $this->actingAs(User::factory()->create())->post(route('collection.store'), $data)->assertForbidden();
        $this->actingAs($collector)->get(route('collection.create'))->assertOk()->assertSee('Coordonnées du propriétaire');
        $this->post(route('collection.store'), $data + ['intent' => 'publish'])->assertSessionHasErrors('intent');
        $this->post(route('collection.store'), $data + [
            'intent' => 'save',
            'photos' => [UploadedFile::fake()->image('photo.jpg', 600, 400)],
        ])->assertSessionHasNoErrors()->assertRedirect(route('collection.index'));

        $record = CollectionRecord::firstOrFail();
        $listing = $record->listing;
        $image = $listing->images()->firstOrFail();
        $public = route('catalog.show', $listing->reference);
        $reviewPhoto = route('collection.photo', [$record, $image->reference]);
        $publish = route('collection.publish', $record);
        $this->assertNull($listing->owner_id);
        $this->assertSame($collector->id, $listing->creator_id);
        $this->assertNotSame($data['owner_contact'], $record->getRawOriginal('owner_contact'));
        $this->get(route('collection.index'))->assertOk()->assertDontSee($data['owner_contact']);
        $this->get($public)->assertNotFound();
        $this->get($reviewPhoto)->assertForbidden();
        $this->post($publish)->assertForbidden();
        $this->patch(route('owner.listings.update', $listing->reference), $data + ['intent' => 'publish'])->assertForbidden();

        $proof = ['proof_reference' => 'TEST-ACCORD-001', 'agreed_on' => now()->toDateString(), 'channel' => 'email', 'text_allowed' => '1'];
        $this->actingAs($admin)->get(route('collection.show', $record))->assertOk()->assertSee($data['owner_contact']);
        $this->get($reviewPhoto)->assertOk();
        $this->post($publish, $proof)->assertSessionHasErrors('images_allowed');
        $this->get($public)->assertNotFound();
        $this->post($publish, $proof + ['images_allowed' => '1'])->assertSessionHasNoErrors();
        $this->assertSame([$image->reference], $record->authorization()->firstOrFail()->scope['media']);
        $this->post($publish, $proof + ['images_allowed' => '1'])->assertConflict();
        $this->get($public)->assertOk()->assertDontSee($data['owner_contact']);

        $this->travel(25)->days();
        $this->get(route('collection.index'))->assertOk()->assertSee('Disponibilité à vérifier');
        $this->travel(6)->days();
        $this->get($public)->assertNotFound();
        $availability = route('collection.availability', $record);
        $this->post($availability)->assertRedirect();
        $this->get($public)->assertOk();

        $owner = User::factory()->create();
        $claimUrl = route('collection.claim', $listing->reference);
        $this->actingAs($collector)->post($claimUrl)->assertForbidden();
        $this->actingAs($owner)->post($claimUrl)->assertRedirect();
        $this->post($claimUrl)->assertRedirect();
        $this->assertSame(1, $record->claims()->count());
        $claim = $record->claims()->firstOrFail();
        $decide = route('collection.claim.decide', [$record, $claim]);
        $decision = ['decision' => 'approved', 'verification_reference' => 'TEST-IDENTITÉ-001'];
        $this->post($decide, $decision + ['identity_verified' => '1'])->assertForbidden();
        $this->actingAs($admin)->post($decide, $decision)->assertSessionHasErrors('identity_verified');
        $this->post($decide, $decision + ['identity_verified' => '1'])->assertSessionHasNoErrors();
        $this->assertSame($owner->id, $listing->fresh()->owner_id);
        $this->actingAs($owner)->get(route('owner.listings.edit', $listing->reference))->assertOk();

        $this->actingAs($admin)->post(route('collection.withdraw', $record))->assertRedirect();
        $this->actingAs($owner)->patch(route('owner.listings.update', $listing->reference), $data + ['intent' => 'publish'])->assertForbidden();
        $this->actingAs($admin);
        $this->post($availability)->assertConflict();
        $this->get($public)->assertNotFound();
        $this->assertTrue($record->authorization()->exists());
    }
}
