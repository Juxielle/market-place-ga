<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Location;
use App\Models\ProfessionalProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_suspends_the_seller_and_an_independent_appeal_restores_access(): void
    {
        $this->seed(CatalogSeeder::class);
        $owner = User::factory()->create();
        $buyer = User::factory()->create();
        $moderator = $this->staff('moderator');
        $reviewer = $this->staff('moderator');
        $listing = $this->listing($owner);
        $public = route('catalog.show', $listing->reference);
        $report = route('content.report', $listing->reference);
        $payload = ['reason' => 'Signalement de recette', 'target' => 'user'];
        $this->actingAs($buyer)->get($public)->assertOk()->assertSee('Compte du vendeur');
        $this->post($report, $payload)->assertRedirect();
        $this->post($report, $payload)->assertRedirect();
        $this->assertDatabaseCount('content_reports', 1);
        $id = DB::table('content_reports')->value('id');
        $decide = route('content-moderation.decide', $id);
        $decision = ['reason' => 'Décision de recette', 'decision' => 'upheld'];
        $this->post($decide, $decision)->assertForbidden();
        $this->actingAs($moderator)->get(route('content-moderation.index'))->assertOk()->assertSee($payload['reason']);
        $this->post($decide, $decision)->assertRedirect();
        $this->get($public)->assertNotFound();

        $this->actingAs($owner->fresh())->get(route('dashboard'))->assertRedirect(route('appeals.index'));
        $this->get(route('appeals.index'))->assertOk()->assertSee('Votre compte est suspendu.');
        $this->post(route('appeals.store', $id), ['reason' => 'Contestation de recette'])->assertRedirect(route('appeals.index'));
        $appeal = route('content-moderation.appeal', DB::table('moderation_appeals')->value('id'));
        $this->actingAs($moderator)->post($appeal, $decision)->assertForbidden();
        $this->actingAs($reviewer)->post($appeal, $decision)->assertRedirect();
        $this->get($public)->assertOk();
        $this->assertNull($owner->fresh()->suspended_at);
        $this->assertDatabaseHas('content_reports', ['id' => $id, 'status' => 'overturned']);
        $this->assertDatabaseCount('audit_logs', 2);
    }

    public function test_content_moderation_hides_a_listing_from_the_site_and_api(): void
    {
        $this->seed(CatalogSeeder::class);
        $owner = User::factory()->create();
        $listing = $this->listing($owner);
        $this->actingAs(User::factory()->create())->post(route('content.report', $listing->reference), [
            'target' => 'listing', 'reason' => 'Signalement annonce',
        ])->assertRedirect();
        $this->actingAs($this->staff('moderator'))->get(route('administration.listing', $listing->reference))->assertOk()->assertSee($listing->title);
        $this->post(route('content-moderation.decide', DB::table('content_reports')->value('id')), [
            'reason' => 'Décision de recette', 'decision' => 'upheld',
        ])->assertRedirect();
        $this->getJson('/api/v1/listings/'.$listing->reference)->assertNotFound();
        $this->get(route('catalog.show', $listing->reference))->assertNotFound();
        $this->assertSame('published', $listing->fresh()->status);
    }

    public function test_admin_manages_references_and_staff_roles_and_seller_can_upload_a_logo(): void
    {
        $this->seed(CatalogSeeder::class);
        Storage::fake('local');
        $user = User::factory()->create();
        $seller = User::factory()->create();
        $admin = $this->staff('admin');
        $category = Category::whereNull('parent_id')->firstOrFail();
        $data = ['name' => 'Sous-catégorie de recette', 'slug' => 'reference-recette', 'active' => 1, 'parent_id' => $category->id];
        $this->actingAs($user)->post(route('references.save', 'categories'), $data)->assertForbidden();
        $this->actingAs($admin)->get(route('administration.overview', ['section' => 'users']))->assertOk()->assertSee($user->email);
        $this->post(route('administration.roles', $user), ['role' => 'collector', 'operation' => 'grant'])->assertRedirect();
        $this->assertTrue($user->can('submit-collection'));
        $this->get(route('references.index', 'categories'))->assertOk();
        $this->post(route('references.save', 'categories'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['slug' => 'reference-recette', 'parent_id' => $category->id]);
        $id = Category::where('slug', 'reference-recette')->value('id');
        $this->post(route('references.save', ['attributes']), [
            'category_id' => $id, 'code' => 'color', 'label' => 'Couleur', 'type' => 'choice', 'options' => "Rouge\nVert", 'required' => 0,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('category_attributes', ['category_id' => $id, 'code' => 'color']);
        $commune = Location::where('slug', 'libreville')->firstOrFail();
        $this->post(route('references.save', ['locations']), [
            'name' => 'Quartier fictif de recette', 'slug' => 'quartier-recette', 'active' => 1, 'parent_id' => $commune->id,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('locations', ['slug' => 'quartier-recette', 'parent_id' => $commune->id]);

        $profile = ProfessionalProfile::forceCreate([
            'user_id' => $seller->id, 'reference' => (string) Str::ulid(), 'name' => 'Vitrine de recette',
            'description' => 'Vitrine fictive de démonstration.',
            'location_id' => Location::where('slug', 'libreville')->value('id'), 'verified_at' => now(),
        ]);
        $logo = route('professionals.logo', $profile->reference);
        $this->get($logo)->assertNotFound();
        $this->actingAs($seller)->post(route('professionals.logo.save'), ['logo' => UploadedFile::fake()->image('logo.png', 200, 200)])
            ->assertSessionHasNoErrors();
        $this->assertNull($profile->fresh()->verified_at);
        $this->get($logo)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get(route('professionals.show', $profile->reference))->assertOk()->assertSee($logo);
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', $role)->value('id'));

        return $user;
    }

    private function listing(User $owner): Listing
    {
        return Listing::forceCreate([
            'reference' => (string) Str::ulid(), 'creator_id' => $owner->id, 'owner_id' => $owner->id,
            'category_id' => Category::where('slug', 'mobilier')->value('id'), 'location_id' => Location::where('slug', 'libreville')->value('id'),
            'title' => 'Annonce de recette', 'description' => 'Description fictive pour la recette.',
            'transaction_type' => 'sale', 'currency' => 'XAF', 'status' => 'published', 'published_at' => now(), 'expires_at' => now()->addDay(),
        ]);
    }
}
