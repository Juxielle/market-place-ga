<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Location;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Str;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use DatabaseMigrations;

    public function test_mysql_search_filters_and_public_api_share_visibility(): void
    {
        $this->seed(CatalogSeeder::class);
        $owner = User::factory()->create();
        $category = Category::where('slug', 'appartements')->firstOrFail();
        $commune = Location::where('slug', 'libreville')->firstOrFail();
        $district = Location::create(['parent_id' => $commune->id, 'country' => 'GA', 'slug' => 'quartier-recette', 'name' => 'Quartier fictif']);
        $base = [
            'creator_id' => $owner->id, 'owner_id' => $owner->id, 'category_id' => $category->id, 'location_id' => $district->id,
            'description' => 'Annonce fictive pour tester le catalogue de recherche.',
            'transaction_type' => 'rental', 'currency' => 'XAF', 'status' => 'published',
            'published_at' => now()->subMinute(), 'expires_at' => now()->addDay(),
        ];
        $first = Listing::forceCreate(['reference' => (string) Str::ulid(), 'title' => 'Appartement panoramique', 'price' => 120000] + $base);
        $first->values()->create(['category_attribute_id' => $category->definitions()->where('code', 'surface')->firstOrFail()->id, 'value' => '42']);
        $second = Listing::forceCreate(['reference' => (string) Str::ulid(), 'title' => 'Appartement lumineux', 'price' => 240000] + $base);
        $draft = Listing::forceCreate(['reference' => (string) Str::ulid(), 'title' => 'Appartement privé', 'price' => 10000, 'status' => 'draft'] + $base);

        $this->get(route('home'))->assertOk()->assertSee('Bricolage et travaux')
            ->assertSee(route('catalog.index', ['category' => 'maisons', 'transaction' => 'rental']))
            ->assertSee('42 m²');
        $this->get(route('catalog.category', 'immobilier'))->assertOk()
            ->assertSee(route('catalog.index', ['category' => 'immobilier', 'transaction' => 'rental']));
        $this->get(route('catalog.show', $first->reference))->assertOk()->assertDontSee('Préparer votre échange')->assertDontSee('les éventuels frais d’agence');

        $this->getJson('/api/v1/listings?q=appartement&sort=price_desc')->assertOk()
            ->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.reference', $second->reference)
            ->assertJsonPath('data.1.reference', $first->reference)->assertJsonMissingPath('data.0.owner_id');
        $this->getJson('/api/v1/listings?q=panoramique')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/listings?q=pa')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/listings?q=%25')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/listings?max_price=150000')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/listings?min_price=150000&max_price=1000')->assertUnprocessable()->assertJsonValidationErrors('max_price');
        $this->getJson('/api/v1/listings?district=quartier-recette&commune=akanda')->assertUnprocessable()->assertJsonValidationErrors('district');

        $filters = http_build_query([
            'category' => 'appartements', 'district' => 'quartier-recette', 'commune' => 'libreville',
            'transaction' => 'rental', 'min_price' => '100000', 'attributes' => ['surface' => '42'],
        ]);
        $this->getJson('/api/v1/listings?'.$filters)->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.reference', $first->reference);
        $this->get('/annonces?'.$filters)->assertOk()->assertSee('Appartement panoramique')->assertDontSee('Appartement lumineux');
        $this->getJson('/api/v1/listings/'.$first->reference)->assertOk()->assertJsonPath('data.attributes.surface', '42');
        $this->get('/api/v1/listings/'.$draft->reference)->assertNotFound()->assertJsonMissingPath('data');
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonFragment(['slug' => 'appartements']);
        $this->getJson('/api/v1/locations')->assertOk()->assertJsonFragment(['slug' => 'quartier-recette']);
    }
}
