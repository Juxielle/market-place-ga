<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\HouseRental;
use App\Models\Listing;
use App\Models\ListingDetails;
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
            ->assertSeeInOrder(['data-step="Lieu et prix"', 'id="price"', 'id="house-deposit"', 'id="house-commission"', 'id="house-visit_fee"', 'data-step="Détails"'], false)
            ->assertSeeInOrder(['id="house-commission"', 'value="30"', 'id="house-visit_fee"', 'value="5000"', 'id="house-terms"', e("Loyer + Caution + Frais d'agence + Frais de visite")], false)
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
            ->assertSeeInOrder(['id="price"', 'id="house-deposit"', 'value="140000"', 'id="house-commission"', 'value="40.5"', 'id="house-visit_fee"', 'value="0"', 'data-step="Détails"'], false)
            ->assertSee('Repère fictif')->assertSee($contacts['whatsapp']);
        $this->get($public)->assertOk()
            ->assertSee('Ozangué, Libreville')->assertSee('Quartier')->assertSee('Ville')->assertSee('Adresse')->assertSee('/ mois')->assertSee('1er niveau')
            ->assertSee('40,5 %')->assertSee('0 FCFA / visite')
            ->assertSeeTextInOrder(['Eau', 'Eau disponible', 'Fréquence', '2 fois par semaine', 'Précision', 'Prise en charge',
                'Électricité', 'Courant disponible', 'Fréquence', 'Précision', 'Compteur personnel', 'Prise en charge'])
            ->assertSee('tel:'.$contacts['phone_3'])->assertSee('Contacter sur WhatsApp')
            ->assertDontSee($contacts['whatsapp']);

        $this->patch(route('owner.listings.update', $listing->reference), array_replace($payload, [
            'intent' => 'save',
            'rental_contacts' => ['phone_1' => '', 'whatsapp' => ''],
        ]))->assertSessionHasNoErrors();
        $this->get($public)->assertOk()->assertDontSee($contacts['phone_1'])->assertDontSee('Contacter sur WhatsApp');
    }

    public function test_offer_details_survive_publication_and_editing(): void
    {
        $this->actingAs(User::factory()->create());
        $cases = [
            ['terrains', 'sale', ['documents' => ['Acte de vente', 'Attestation de cession'], 'water' => 'Non', 'district' => 'Lalala'], 'Acte de vente, Attestation de cession'],
            ['voitures', 'rental', ['events' => ['Voyage', 'Mariage'], 'minimum' => 2, 'maximum' => 7], 'Voyage, Mariage'],
            ['motos', 'sale', ['unique' => 'Non', 'offer' => 'Vente et location'], 'Vente et location'],
            ['electronique', 'sale', ['ram' => '16 Go', 'previous_price' => 200000, 'warranty_unit' => 'Mois'], '200 000 FCFA'],
            ['plomberie', 'service', ['trade' => 'Plombier', 'services' => ['Plomberie', 'Vidange de fosse septique']], 'Vidange de fosse septique'],
        ];
        foreach ($cases as [$slug, $type, $details, $expected]) {
            $category = Category::whereSlug($slug)->firstOrFail();
            $attributes = $category->definitions->whereIn('code', ['type_produit', 'garantie'])
                ->mapWithKeys(fn ($field) => [$field->id => $field->code === 'garantie' ? '12' : 'Smartphone'])->all();
            $payload = array_replace($this->listingData(), [
                'category_id' => $category->id,
                'transaction_type' => $type,
                'attributes' => $attributes,
                'intent' => 'publish',
                'rental_details' => $details + ['address' => 'Rue des Palmiers'],
                'rental_contacts' => ['phone_1' => '+15550100001', 'whatsapp' => '+15550100002', 'consent' => '1'],
            ]);
            $this->post(route('owner.listings.store'), $payload)->assertSessionHasNoErrors();
            $listing = Listing::whereCategoryId($category->id)->firstOrFail();
            $this->assertEquals($payload['rental_details'], $listing->rental_details);
            $this->get(route('owner.listings.edit', $listing->reference))->assertOk()->assertSee('Rue des Palmiers');
            $page = $this->get(route('catalog.show', $listing->reference))->assertOk()
                ->assertSee($expected)->assertSee('Ville')->assertSee('Adresse')->assertSee('Rue des Palmiers')->assertSee('tel:+15550100001')
                ->assertSee('Contacter sur WhatsApp')->assertDontSee('+15550100002');
            $profile = $listing->detailProfile();
            foreach (ListingDetails::groups($profile) as $fields) {
                foreach ($fields as [$label]) {
                    $page->assertSeeText($label);
                }
            }
            $page->assertSeeText(ListingDetails::PRICES[$profile]);
            if ($slug === 'electronique') {
                $page->assertSee('16 Go')->assertSee('Smartphone')->assertSee('<del', false);
            }
        }
    }

    public function test_offer_details_are_validated_for_the_selected_transaction(): void
    {
        $this->actingAs(User::factory()->create());
        foreach ([
            ['terrains', 'sale', ['documents' => ['Inconnu']], 'documents.0'],
            ['voitures', 'rental', ['minimum' => 4, 'maximum' => 2], 'maximum'],
            ['voitures', 'sale', ['events' => ['Voyage']], null],
            ['electromenager', 'sale', ['previous_price' => 100000], 'previous_price'],
            ['electromenager', 'sale', ['ram' => '16 Go'], 'ram'],
        ] as [$slug, $type, $details, $error]) {
            $this->post(route('owner.listings.store'), array_replace($this->listingData(), [
                'category_id' => Category::whereSlug($slug)->value('id'),
                'transaction_type' => $type,
                'attributes' => [],
                'intent' => 'save',
                'rental_details' => $details,
            ]))->assertSessionHasErrors($error ? 'rental_details.'.$error : 'rental_details');
        }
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

    public function test_unlisted_attributes_are_rejected_by_offer_type(): void
    {
        $this->actingAs(User::factory()->create());
        foreach ([
            ['maisons', 'rental', 'surface'],
            ['terrains', 'sale', 'titre_foncier'],
            ['voitures', 'rental', 'kilometrage'],
            ['motos', 'sale', 'annee'],
            ['electronique', 'sale', 'etat'],
            ['plomberie', 'service', 'devis'],
        ] as [$slug, $transaction, $code]) {
            $category = Category::whereSlug($slug)->firstOrFail();
            $field = $category->definitions()->where('code', $code)->firstOrFail();
            $this->post(route('owner.listings.store'), array_replace($this->listingData(), [
                'category_id' => $category->id,
                'transaction_type' => $transaction,
                'attributes' => [$field->id => '1'],
                'intent' => 'save',
            ]))->assertSessionHasErrors('attributes');
            $this->getJson('/api/v1/listings?'.http_build_query([
                'category' => $slug, 'transaction' => $transaction, 'attributes' => [$code => '1'],
            ]))->assertUnprocessable()->assertJsonValidationErrors('attributes.'.$code);
        }
    }

    public function test_printers_reject_technical_attributes(): void
    {
        $this->actingAs(User::factory()->create());
        $category = Category::whereSlug('electronique')->firstOrFail();
        $ids = $category->definitions->pluck('id', 'code');
        $this->post(route('owner.listings.store'), array_replace($this->listingData(), [
            'category_id' => $category->id,
            'transaction_type' => 'sale',
            'attributes' => [$ids['type_produit'] => 'Imprimante', $ids['marque'] => 'Exemple'],
            'rental_details' => ['ram' => '8 Go'],
            'intent' => 'save',
        ]))->assertSessionHasErrors(['attributes', 'rental_details.ram']);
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
            'attributes' => [$definitions['type_produit'] => 'Ordinateur', $definitions['marque'] => 'Marque de recette'],
            'intent' => 'publish',
        ]);

        $this->actingAs($owner)->get(route('owner.listings.create'))->assertOk()->assertSee('Capacité de stockage');
        $this->post(route('owner.listings.store'), array_replace($listing, ['attributes' => [$definitions['type_produit'] => 'Invalide']]))
            ->assertSessionHasErrors('attributes.'.$definitions['type_produit']);
        $this->post(route('owner.listings.store'), $listing)->assertSessionHasNoErrors()->assertRedirect();
        $product = Listing::where('title', $listing['title'])->firstOrFail();
        $this->get(route('catalog.show', $product->reference))->assertOk()
            ->assertSeeInOrder(['Caractéristiques', 'Ordinateur', 'Capacité de stockage', 'Non renseigné', 'Description'])
            ->assertSee('Marque de recette')->assertDontSee('Pointure')
            ->assertDontSee('id="listing-characteristics"', false)->assertDontSee('Détails de l’annonce')
            ->assertDontSee('Voir les caractéristiques')->assertSee('Tout voir')
            ->assertSee('x-data="{ expanded: true }"', false);
        $filters = array_fill_keys($definitions->keys()->all(), '');
        $filters['type_produit'] = 'Ordinateur';
        $filters['marque'] = 'Marque de recette';
        $this->get(route('catalog.index', ['category' => 'electronique', 'attributes' => $filters]))
            ->assertOk()->assertSee($listing['title']);

        $this->seed(CatalogSeeder::class);
        $this->assertSame($definitions->all(), $category->definitions()->pluck('id', 'code')->all());
        $this->assertSame(2, $product->values()->count());
    }

    public function test_product_gallery_displays_all_six_photos_and_keeps_the_first_as_cover(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $this->post(route('owner.listings.store'), array_replace($this->listingData(), [
            'category_id' => Category::whereSlug('electronique')->value('id'),
            'transaction_type' => 'sale',
            'attributes' => [],
            'intent' => 'publish',
            'photos' => array_map(fn ($n) => UploadedFile::fake()->image("photo-$n.jpg", 600, 400), range(1, 6)),
        ]))->assertSessionHasNoErrors();

        $listing = Listing::firstOrFail();
        $this->assertCount(6, $listing->images);
        $this->assertTrue($listing->cover->is($listing->images->first()));
        $page = $this->get(route('catalog.show', $listing->reference))->assertOk()
            ->assertSee('Afficher la photo 6')->assertSee('Photo suivante')->assertSee('Photo précédente');
        foreach ($listing->images as $image) {
            $page->assertSee(route('catalog.photo', [$listing->reference, $image->reference, 'thumb']))
                ->assertSee($image->reference);
        }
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
        $galleries = $listings->filter(fn ($listing) => in_array($listing->category->parent->slug, ['produits', 'services']));
        $this->assertCount(8, $galleries);
        foreach ($galleries as $listing) {
            $this->assertSame([1, 2], $listing->images->pluck('position')->all());
            $second = $listing->images->last();
            $this->get(route('catalog.show', $listing->reference))->assertOk()
                ->assertSee('Afficher la photo 2')->assertSee($second->reference);
            $this->get(route('catalog.photo', [$listing->reference, $second->reference, 'display']))->assertOk();
        }

        $first = $galleries->first();
        $first->images->last()->delete();
        $this->seed(DemoCatalogSeeder::class);
        foreach ($galleries as $listing) {
            $this->assertCount(2, $listing->fresh()->images);
            $this->assertTrue($listing->images->first()->is($listing->fresh()->cover));
        }

        $camera = $listings->firstWhere('title', '[Démo] Appareil photo hybride avec objectif');
        $footer = 'Exemple fictif. Illustrations générées par IA.';
        $this->assertStringNotContainsString($footer, $camera->getRawOriginal('description'));
        $camera->update(['description' => $camera->description."\n\n".$footer]);
        $this->get(route('catalog.show', $camera->reference))->assertOk()
            ->assertDontSee($footer)->assertSee('Caractéristiques')
            ->assertDontSee('Carte SD 64 Go incluse')->assertDontSee('>RAM<', false)
            ->assertSee('Prix barré')->assertSee('Unité de garantie')->assertSee('Adresse')->assertSee('Non renseigné');
        $this->getJson('/api/v1/listings/'.$camera->reference)->assertOk()
            ->assertJsonMissingPath('data.attributes.stockage')->assertJsonMissingPath('data.attributes.etat');
        $plumber = $listings->first(fn ($listing) => $listing->category->slug === 'plomberie');
        $this->get(route('catalog.show', $plumber->reference))->assertOk()
            ->assertSee('Métier')->assertSee('Services proposés')->assertSee('Diagnostic et dépannage de fuites')
            ->assertSee('Ville')->assertSee('Adresse')->assertDontSee('Intervention d’urgence');
        $moto = $listings->first(fn ($listing) => $listing->category->slug === 'motos');
        $this->get(route('catalog.show', $moto->reference))->assertOk()
            ->assertSee('Marques disponibles')->assertSee('Modèles disponibles')->assertSee('Catégories disponibles')
            ->assertSee('Routière urbaine')->assertSee('Véhicule unique')->assertDontSee('Cylindrée');
        $studio = $listings->firstWhere('title', '[Démo] Studio à louer à Ozangué');
        $rentalFields = array_merge(...array_values(HouseRental::GROUPS));
        $this->assertEqualsCanonicalizing(array_keys($rentalFields), array_keys($studio->rental_details));
        $this->assertSame('Ozangué', $studio->detailGroups()['Adresse publique']['district'][2]);
        $this->assertSame('Libreville', $studio->detailGroups()['Adresse publique']['city'][2]);
        $this->get(route('catalog.show', $studio->reference))->assertOk()
            ->assertSee('Juste après la Gaboprix')->assertSee('140 000 FCFA')->assertSee('40 %')
            ->assertSee('5 000 FCFA / visite')->assertSee('Coordonnées fictives')->assertSeeInOrder(['+241 74 00 00 01', '+241 66 00 00 02', '+241 77 00 00 03', '+241 62 00 00 04'])
            ->assertDontSee('id="listing-characteristics"', false)->assertSee('id="listing-description"', false)
            ->assertSee('id="listing-price"', false)->assertSee('id="listing-facts"', false)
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
