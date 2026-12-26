<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\ProfessionalProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfessionalProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_professional_can_create_a_public_storefront_and_only_staff_can_verify_it(): void
    {
        $this->seed(CatalogSeeder::class);
        $owner = User::factory()->create();
        $moderator = User::factory()->create();
        $moderator->roles()->attach(Role::where('code', 'moderator')->value('id'));
        $data = [
            'name' => 'Atelier de recette',
            'description' => 'Présentation fictive à utiliser pour les tests.',
            'location_id' => Location::where('slug', 'libreville')->value('id'),
        ];

        $this->put(route('professionals.save'), $data)->assertRedirect(route('login'));
        $this->actingAs($owner)->get(route('professionals.edit'))->assertOk();
        $this->put(route('professionals.save'), $data)->assertSessionHasNoErrors();
        $profile = ProfessionalProfile::firstOrFail();
        $this->get(route('professionals.edit'))->assertOk()->assertSee('Aperçu')->assertSee($data['name']);
        $public = route('professionals.show', $profile->reference);
        $verify = route('professionals.verify', $profile->reference);
        $this->get($public)->assertOk()->assertSee($data['name'])->assertDontSee($owner->email)->assertDontSee('Professionnel vérifié');
        $this->get(route('professionals.index'))->assertOk()->assertSee($data['name']);

        $decision = ['decision' => 'verify', 'reason' => 'Contrôle de recette', 'revision' => $profile->revision()];
        $this->post($verify, $decision)->assertForbidden();
        $this->actingAs($moderator)->get(route('professionals.review'))->assertOk()->assertSee($data['name']);
        $this->post($verify, $decision)->assertSessionHasNoErrors();
        $this->get($public)->assertOk()->assertSee('Professionnel vérifié');
        $this->assertDatabaseHas('audit_logs', ['action' => 'professional.verified', 'actor_id' => $moderator->id]);

        $this->actingAs($owner)->put(route('professionals.save'), $data + ['public_email' => 'atelier@example.test'])->assertSessionHasNoErrors();
        $this->get($public)->assertOk()->assertSee('atelier@example.test')->assertDontSee('Professionnel vérifié');
        $this->assertDatabaseCount('professional_profiles', 1);
        $this->actingAs($moderator)->post($verify, $decision)->assertConflict();
    }
}
