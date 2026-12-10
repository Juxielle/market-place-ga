<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\HouseRental;
use App\Models\Listing;
use App\Models\Location;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\DemoCatalogSeeder;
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

    public function test_house_rental_form_and_listing_show_structured_details_and_consented_contacts(): void
    {
        $owner = User::factory()->create();
        $category = Category::where('slug', 'maisons')->firstOrFail();
        $district = Location::where('slug', 'ozangue')->firstOrFail();
        $this->assertSame('libreville', $district->parent->slug);
        $this->actingAs($owner)->get(route('owner.listings.create'))->assertOk()
            ->assertSee('Ozangué')->assertSee('Nombre de douches')->assertSee('Numéro WhatsApp');

        $details = [
            'landmark' => 'Repère fictif',
            'kind' => 'Studio',
            'shower_count' => 2,
            'level' => 1,
            'water_frequency' => '2 fois par semaine',
            'electricity_notes' => 'Compteur personnel',
            'deposit' => 140000,
            'commission' => 40.5,
            'visit_fee' => 0,
        ];
        $contacts = ['phone_1' => '+15550100001', 'phone_3' => '+15550100003', 'whatsapp' => '+15550100004'];
        $payload = array_replace($this->listingData(), [
            'category_id' => $category->id,
            'location_id' => $district->id,
            'transaction_type' => 'rental',
            'price' => 140000,
            'intent' => 'publish',
            'attributes' => [],
            'rental_details' => $details,
            'rental_contacts' => $contacts,
        ]);
        $store = route('owner.listings.store');
        $this->post($store, $payload)->assertSessionHasErrors('rental_contacts.consent');
        $payload['rental_contacts']['consent'] = '1';
        $this->post($store, array_replace($payload, ['transaction_type' => 'sale']))
            ->assertSessionHasErrors(['rental_details', 'rental_contacts']);
        $this->post($store, $payload)->assertSessionHasNoErrors()->assertRedirect();

        $listing = Listing::firstOrFail();
        $public = route('catalog.show', $listing->reference);
        $this->assertStringNotContainsString($contacts['phone_1'], $listing->getRawOriginal('rental_phones'));
        $this->get(route('owner.listings.edit', $listing->reference))->assertOk()
            ->assertSee('Repère fictif')->assertSee($contacts['whatsapp']);
        $this->get($public)->assertOk()
            ->assertSee('Ozangué, Libreville')->assertSee('/ mois')->assertSee('1er niveau')
            ->assertSee('40,5 %')->assertSee('0 FCFA / visite')->assertSee('Compteur personnel')
            ->assertSee('tel:'.$contacts['phone_3'])->assertSee('Contacter sur WhatsApp')
            ->assertDontSee($contacts['whatsapp']);

        $this->patch(route('owner.listings.update', $listing->reference), array_replace($payload, [
            'intent' => 'save',
            'rental_contacts' => ['phone_1' => '', 'whatsapp' => ''],
        ]))->assertSessionHasNoErrors();
        $this->get($public)->assertOk()->assertDontSee($contacts['phone_1'])->assertDontSee('Contacter sur WhatsApp');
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

    public function test_discovery_excludes_private_demo_and_expired_listings(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
        $this->get('/sitemap.xml')->assertNotFound();
        config(['marketplace.indexable' => true, 'app.url' => route('home')]);

        $this->actingAs(User::factory()->create());
        foreach ([
            'Annonce publique de recette' => 'publish',
            'Annonce privée de recette' => 'save',
            '[Démo] Exemple fictif' => 'publish',
            'Annonce expirée de recette' => 'publish',
        ] as $title => $intent) {
            $this->post(route('owner.listings.store'), array_replace($this->listingData(), compact('title', 'intent')))
                ->assertSessionHasNoErrors()->assertRedirect();
        }
        $listings = Listing::all()->keyBy('title');
        $listings['Annonce expirée de recette']->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->get(route('dashboard'))->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->post(route('logout'));

        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.route('discovery.sitemap'));
        $index = $this->get('/sitemap.xml')->assertOk()->streamedContent();
        $this->assertStringContainsString('/sitemap/annonces/1.xml', $index);
        $urls = $this->get('/sitemap/annonces/1.xml')->assertOk()->streamedContent();
        $publicUrl = route('catalog.show', $listings['Annonce publique de recette']->reference);
        $this->assertStringContainsString($publicUrl, $urls);
        foreach (['Annonce privée de recette', '[Démo] Exemple fictif', 'Annonce expirée de recette'] as $title) {
            $this->assertStringNotContainsString($listings[$title]->reference, $urls);
        }
        $this->get($publicUrl)->assertOk()->assertSee('<link rel="canonical" href="'.$publicUrl.'">', false)
            ->assertSee('<script type="application/ld+json">', false);
        $this->get(route('catalog.show', $listings['[Démo] Exemple fictif']->reference))->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get('/annonces?q=recette')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_extended_product_attributes_are_optional_filterable_and_category_specific(): void
    {
        $category = Category::where('slug', 'electronique')->firstOrFail();
        $definitions = $category->definitions()->pluck('id', 'code');
        $owner = User::factory()->create();
        $listing = array_replace($this->listingData(), [
            'title' => 'Ordinateur de recette',
            'category_id' => $category->id,
            'transaction_type' => 'sale',
            'attributes' => [$definitions['etat'] => 'Reconditionné', $definitions['marque'] => 'Marque de recette'],
            'intent' => 'publish',
        ]);

        $this->actingAs($owner)->get(route('owner.listings.create'))->assertOk()->assertSee('Capacité de stockage');
        $this->post(route('owner.listings.store'), array_replace($listing, ['attributes' => [$definitions['etat'] => 'Invalide']]))
            ->assertSessionHasErrors('attributes.'.$definitions['etat']);
        $this->post(route('owner.listings.store'), $listing)->assertSessionHasNoErrors()->assertRedirect();
        $product = Listing::where('title', $listing['title'])->firstOrFail();
        $this->get(route('catalog.show', $product->reference))->assertOk()
            ->assertSeeInOrder(['Caractéristiques', 'Reconditionné', 'Capacité de stockage', 'Non renseigné', 'Description'])
            ->assertSee('Marque de recette')->assertDontSee('Pointure');
        $filters = array_fill_keys($definitions->keys()->all(), '');
        $filters['etat'] = 'Reconditionné';
        $this->get(route('catalog.index', ['category' => 'electronique', 'attributes' => $filters]))
            ->assertOk()->assertSee($listing['title']);

        $this->seed(CatalogSeeder::class);
        $this->assertSame($definitions->all(), $category->definitions()->pluck('id', 'code')->all());
        $this->assertSame(2, $product->values()->count());
    }

    public function test_demonstration_listings_fill_every_category_attribute(): void
    {
        Storage::fake('local');
        $this->seed(DemoCatalogSeeder::class);
        $listings = Listing::with('category.definitions', 'values')->get();

        $this->assertCount(25, $listings);
        foreach ($listings as $listing) {
            $values = $listing->values->pluck('value', 'category_attribute_id');
            $this->assertEqualsCanonicalizing($listing->category->definitions->modelKeys(), $values->keys()->all(), $listing->title);
            foreach ($listing->category->definitions->where('type', 'choice') as $definition) {
                $this->assertContains($values[$definition->id], $definition->options, $listing->title.' · '.$definition->code);
            }
        }
        $camera = $listings->firstWhere('title', '[Démo] Appareil photo hybride avec objectif');
        $this->get(route('catalog.show', $camera->reference))->assertOk()
            ->assertSee('Carte SD 64 Go incluse')->assertDontSee('Non renseigné');
        $studio = $listings->firstWhere('title', '[Démo] Studio à louer à Ozangué');
        $rentalFields = array_merge(...array_values(HouseRental::GROUPS));
        $this->assertEqualsCanonicalizing(array_keys($rentalFields), array_keys($studio->rental_details));
        $this->get(route('catalog.show', $studio->reference))->assertOk()
            ->assertSee('Juste après la Gaboprix')->assertSee('140 000 FCFA')->assertSee('40 %')
            ->assertSee('5 000 FCFA / visite')->assertSee('Coordonnées fictives')->assertSee('+1 202 555 0104')
            ->assertDontSee('id="listing-characteristics"', false)->assertDontSee('id="listing-description"', false)
            ->assertDontSee('Contacter sur WhatsApp')->assertDontSee('href="tel:', false);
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
            'attributes' => [$category->definitions()->where('code', 'surface')->firstOrFail()->id => 42],
        ];
    }
}
