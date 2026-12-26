<?php

namespace Tests\Feature;

use App\Models\AdvertisingCampaign;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Location;
use App\Models\PaymentTransaction;
use App\Models\ProfessionalProfile;
use App\Models\PromotionPlan;
use App\Models\Role;
use App\Models\User;
use App\Services\Payments\SandboxPaymentProvider;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\OfferSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MonetizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_payment_activates_sponsorship_once_and_refunds_revoke_it(): void
    {
        $this->seed([CatalogSeeder::class, OfferSeeder::class]);
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', 'admin')->value('id'));
        $listing = Listing::forceCreate([
            'reference' => (string) Str::ulid(), 'creator_id' => $owner->id, 'owner_id' => $owner->id,
            'category_id' => Category::where('slug', 'mobilier')->value('id'), 'location_id' => Location::where('slug', 'libreville')->value('id'),
            'title' => 'Mobilier de recette', 'description' => 'Description fictive pour le test de paiement.',
            'transaction_type' => 'sale', 'currency' => 'XAF', 'status' => 'published', 'published_at' => now(), 'expires_at' => now()->addDays(5),
        ]);
        $plan = PromotionPlan::where('code', 'boost')->firstOrFail();
        $data = ['plan' => $plan->id, 'listing' => $listing->id, 'request_key' => (string) Str::uuid()];
        $this->actingAs($admin)->post(route('payments.checkout'), $data)->assertForbidden();
        $this->actingAs($owner)->get(route('payments.index'))->assertOk()->assertSee('Mettre une annonce en avant');
        $boost = route('payments.index', ['listing' => $listing->reference]);
        $this->get(route('owner.listings.index'))->assertOk()->assertSee($boost)->assertSee('Booster');
        $this->get($boost)->assertOk()->assertSee('value="'.$listing->id.'" selected', false);
        $this->actingAs(User::factory()->create())->get($boost)->assertRedirect(route('owner.listings.index'));
        $this->actingAs($owner);
        $this->post(route('payments.checkout'), $data)->assertRedirect();
        $payment = PaymentTransaction::firstOrFail();
        $this->post(route('payments.checkout'), $data)->assertRedirect(route('payments.show', $payment->reference));
        $this->assertDatabaseCount('payment_transactions', 1);
        $this->get(route('payments.show', $payment->reference))->assertOk()->assertSee('En attente');
        $this->assertDatabaseCount('listing_promotions', 0);

        $plan->update(['price' => 3000]);
        $provider = app(SandboxPaymentProvider::class);
        [$body, $signature] = $provider->event($payment, 'paid');
        $url = '/api/v1/payments/webhooks/sandbox';
        $this->call('POST', $url, server: ['HTTP_X_PAYMENT_SIGNATURE' => 'bad'], content: $body)->assertUnauthorized();
        $this->assertDatabaseCount('listing_promotions', 0);
        $altered = str_replace('"amount":1000', '"amount":3000', $body);
        $this->assertNotSame($body, $altered);
        $this->call('POST', $url, server: ['HTTP_X_PAYMENT_SIGNATURE' => hash_hmac('sha256', "marketplace:sandbox:v1\n".$altered, config('app.key'))], content: $altered)->assertUnprocessable();
        $this->call('POST', $url, server: ['HTTP_X_PAYMENT_SIGNATURE' => $signature], content: $body)->assertNoContent();
        $this->call('POST', $url, server: ['HTTP_X_PAYMENT_SIGNATURE' => $signature], content: $body)->assertNoContent();
        $this->assertDatabaseCount('payment_events', 1);
        $this->assertDatabaseCount('listing_promotions', 1);
        $this->assertSame(1000, $payment->fresh()->amount);
        $this->get(route('home'))->assertOk()->assertSee('Annonces sponsorisées');

        $refund = route('monetization.refund', $payment->reference);
        $partial = ['amount' => 400, 'reason' => 'Remboursement de recette', 'request_key' => (string) Str::uuid()];
        $this->post($refund, $partial)->assertForbidden();
        $this->actingAs($admin)->get(route('monetization.index', ['section' => 'payments']))->assertOk()->assertSee($payment->reference);
        $this->post($refund, $partial)->assertSessionHasNoErrors();
        $this->post($refund, $partial)->assertSessionHasNoErrors();
        $this->assertSame(400, $payment->fresh()->refunded_amount);
        $this->get(route('home'))->assertOk()->assertSee('Annonces sponsorisées');
        $this->post($refund, array_replace($partial, ['amount' => 600, 'request_key' => (string) Str::uuid()]))->assertSessionHasNoErrors();
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->get(route('monetization.payment', $payment->reference))->assertOk()->assertSee('Remboursement de recette');
        $this->get(route('home'))->assertOk()->assertDontSee('Annonces sponsorisées');
        $this->artisan('marketplace:reconcile-payments')->assertSuccessful();
    }

    public function test_sandbox_continues_after_a_failed_order_and_activates_a_professional_subscription(): void
    {
        $this->seed([CatalogSeeder::class, OfferSeeder::class]);
        $user = User::factory()->create();
        $profile = ProfessionalProfile::forceCreate([
            'user_id' => $user->id, 'reference' => (string) Str::ulid(), 'name' => 'Vitrine de recette',
            'description' => 'Vitrine fictive de démonstration.',
            'location_id' => Location::where('slug', 'libreville')->value('id'),
        ]);
        $plan = PromotionPlan::where('code', 'pro')->firstOrFail();
        $this->actingAs($user)->post(route('payments.checkout'), ['plan' => $plan->id, 'request_key' => (string) Str::uuid()])->assertRedirect();
        $order = PaymentTransaction::firstOrFail();
        $this->post(route('payments.simulate', $order->reference), ['result' => 'failed'])->assertRedirect();
        $this->assertSame('failed', $order->fresh()->status);
        $this->assertDatabaseCount('subscriptions', 0);
        $this->post(route('payments.checkout'), ['plan' => $plan->id, 'request_key' => (string) Str::uuid()])->assertRedirect();
        $this->post(route('payments.simulate', PaymentTransaction::latest('id')->value('reference')), ['result' => 'paid'])->assertRedirect();
        $this->assertDatabaseCount('subscriptions', 1);
        $this->get(route('professionals.show', $profile->reference))->assertOk()->assertSee('Vitrine premium');
    }

    public function test_production_disables_sandbox_purchases_and_webhooks(): void
    {
        $this->seed(OfferSeeder::class);
        $this->app->instance('env', 'production');
        $this->withoutMiddleware(PreventRequestForgery::class);
        $plan = PromotionPlan::where('code', 'pro')->firstOrFail();
        $this->actingAs(User::factory()->create())->post(route('payments.checkout'), [
            'plan' => $plan->id, 'request_key' => (string) Str::uuid(),
        ])->assertNotFound();
        $this->postJson('/api/v1/payments/webhooks/sandbox', [])->assertNotFound();
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_admin_campaign_counts_impressions_and_clicks_only_during_its_window(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', 'admin')->value('id'));
        $now = now(config('marketplace.timezone'));
        $data = [
            'advertiser' => 'Annonceur fictif', 'title' => 'Campagne de recette', 'destination' => 'https://example.test/offre',
            'starts_at' => $now->copy()->subHour()->format('Y-m-d\TH:i'), 'ends_at' => $now->copy()->addHour()->format('Y-m-d\TH:i'), 'active' => 1,
        ];
        $this->actingAs($admin)->get(route('monetization.index', ['section' => 'campaigns']))->assertOk();
        $this->post(route('monetization.campaign'), $data)->assertSessionHasNoErrors();
        $campaign = AdvertisingCampaign::firstOrFail();
        $this->get(route('home'))->assertOk()->assertSee($data['title']);
        $this->get(route('home'))->assertOk()->assertSee('Publicité');
        $this->assertSame(2, (int) DB::table('advertising_impressions')->value('total'));
        $this->post(route('advertising.click', $campaign->reference), [], ['Accept' => 'application/json'])
            ->assertStatus(303)->assertRedirect($data['destination']);
        $this->post(route('advertising.click', $campaign->reference), [], ['Accept' => 'text/html'])
            ->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertSee($data['destination']);
        $this->assertSame(2, (int) DB::table('advertising_clicks')->value('total'));
        $this->travel(2)->hours();
        $this->post(route('advertising.click', $campaign->reference))->assertNotFound();
        $this->get(route('home'))->assertOk()->assertDontSee($data['title']);
    }
}
