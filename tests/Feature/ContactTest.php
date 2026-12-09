<?php

namespace Tests\Feature;

use App\Livewire\ConversationHistory;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_favorites_are_idempotent_and_show_only_public_listings(): void
    {
        $listing = $this->publishedListing(User::factory()->create());
        $visitor = User::factory()->create();
        $this->put(route('favorites.store', $listing->reference))->assertRedirect(route('login'));
        $this->actingAs($visitor)->put(route('favorites.store', $listing->reference))->assertRedirect();
        $this->put(route('favorites.store', $listing->reference))->assertRedirect();
        $this->assertDatabaseCount('favorites', 1);
        $this->get(route('favorites.index'))->assertOk()->assertSee($listing->title);

        $listing->forceFill(['status' => 'archived'])->save();
        $this->get(route('favorites.index'))->assertOk()->assertDontSee($listing->title);
        $this->delete(route('favorites.destroy', $listing->reference))->assertRedirect();
        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_whatsapp_requires_explicit_consent_and_public_visibility(): void
    {
        $owner = User::factory()->create();
        $listing = $this->publishedListing($owner);
        $number = '+24100000000';
        $this->actingAs(User::factory()->create())->post(route('owner.contact.store', $listing->reference), [
            'whatsapp_number' => $number, 'consent' => '1',
        ])->assertForbidden();

        $this->actingAs($owner)->post(route('owner.contact.store', $listing->reference), ['whatsapp_number' => $number])
            ->assertSessionHasErrors('consent');
        $this->assertDatabaseCount('listing_contacts', 0);
        $this->post(route('owner.contact.store', $listing->reference), ['whatsapp_number' => $number, 'consent' => '1'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNotSame($number, DB::table('listing_contacts')->value('whatsapp_number'));

        $this->post(route('logout'));
        $this->get(route('catalog.show', $listing->reference))->assertOk()->assertSee('Contacter sur WhatsApp')->assertDontSee($number);
        $this->getJson('/api/v1/listings/'.$listing->reference)->assertOk()->assertDontSee($number)->assertJsonMissingPath('data.owner_id');
        $response = $this->post(route('catalog.whatsapp', $listing->reference), [], ['Accept' => 'application/json'])->assertStatus(303);
        $this->assertStringStartsWith('https://wa.me/24100000000?text=', $response->headers->get('Location'));
        $this->assertStringContainsString($listing->reference, $response->headers->get('Location'));
        $this->post(route('catalog.whatsapp', $listing->reference), [], ['Accept' => 'text/html'])->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')->assertSee($response->headers->get('Location'));
        $this->assertDatabaseHas('contact_events', ['listing_id' => $listing->id, 'channel' => 'whatsapp']);
        $listing->forceFill(['status' => 'archived'])->save();
        $this->post(route('catalog.whatsapp', $listing->reference))->assertNotFound();

        $listing->forceFill(['status' => 'published'])->save();
        $this->actingAs($owner)->delete(route('owner.contact.destroy', $listing->reference))->assertRedirect();
        $this->post(route('catalog.whatsapp', $listing->reference))->assertNotFound();
        $this->assertDatabaseCount('contact_events', 2);
    }

    public function test_messaging_enforces_participants_read_receipts_reporting_and_blocking(): void
    {
        $owner = User::factory()->create();
        $listing = $this->publishedListing($owner);
        $buyer = User::factory()->create();
        $outsider = User::factory()->create();

        $this->actingAs($buyer)->post(route('messages.start', $listing->reference))->assertRedirect();
        $conversation = Conversation::firstOrFail();
        $thread = route('messages.show', $conversation->reference);
        $this->post(route('messages.start', $listing->reference))->assertRedirect($thread);
        $this->assertDatabaseCount('conversations', 1);

        $send = route('messages.send', $conversation->reference);
        $this->post($send, ['body' => 'Bonjour <script>texte</script>'])->assertRedirect($thread);
        $this->assertSame(1, $owner->unreadNotifications()->count());
        $message = $conversation->messages()->firstOrFail();

        $this->actingAs($outsider)->get($thread)->assertForbidden();
        $this->post($send, ['body' => 'Message interdit'])->assertForbidden();

        $this->actingAs($owner)->get(route('messages.index'))->assertOk()->assertSee('1 notification non lue');
        $this->get($thread)->assertOk()->assertSee('Bonjour &lt;script&gt;texte&lt;/script&gt;', false);
        $this->assertSame(0, $owner->unreadNotifications()->count());
        $this->assertDatabaseHas('conversation_participants', [
            'conversation_id' => $conversation->id, 'user_id' => $owner->id, 'last_read_message_id' => $message->id,
        ]);
        $report = route('messages.report', [$conversation->reference, $message->reference]);
        $this->post($report, ['reason' => 'Motif de recette fictif'])->assertRedirect();
        $this->post($report, ['reason' => 'Motif de recette fictif'])->assertRedirect();
        $this->assertDatabaseCount('reports', 1);

        $this->post(route('messages.block', $conversation->reference))->assertRedirect();
        $this->actingAs($buyer)->get($thread)->assertOk()->assertSee('Lu')->assertSee('indisponible');
        $this->post($send, ['body' => 'Message bloqué'])->assertSessionHasErrors('body');
        $this->post(route('messages.start', $listing->reference))->assertSessionHasErrors('body');
        $this->assertDatabaseCount('messages', 1);

        $this->actingAs($owner)->delete(route('messages.unblock', $conversation->reference))->assertRedirect();
        $this->actingAs($buyer)->post($send, ['body' => 'Nouvel échange'])->assertSessionHasNoErrors()->assertRedirect($thread);
        $this->assertDatabaseCount('messages', 2);
        $this->actingAs($owner);
        Livewire::test(ConversationHistory::class, ['reference' => $conversation->reference])
            ->call('$refresh')->assertSee('Nouvel échange');
        $this->assertSame(0, $owner->unreadNotifications()->count());
    }

    public function test_moderator_can_record_a_single_audited_decision(): void
    {
        $owner = User::factory()->create();
        $listing = $this->publishedListing($owner);
        $buyer = User::factory()->create();
        $moderator = User::factory()->create();
        $moderator->roles()->attach(Role::where('code', 'moderator')->value('id'));

        $this->actingAs($buyer)->post(route('messages.start', $listing->reference))->assertRedirect();
        $conversation = Conversation::firstOrFail();
        $this->post(route('messages.send', $conversation->reference), ['body' => 'Message de recette'])->assertRedirect();
        $this->actingAs($owner)->post(route('messages.report', [$conversation->reference, $conversation->messages()->firstOrFail()->reference]), [
            'reason' => 'Signalement de recette',
        ])->assertRedirect();

        $url = route('moderation.reports');
        $id = DB::table('reports')->value('id');
        $decision = route('moderation.reports.decide', $id);
        $this->get($url)->assertForbidden();
        $this->post($decision)->assertForbidden();
        $this->actingAs($moderator)->get($url)->assertOk()->assertSee('Message de recette')->assertSee('Signalement de recette');
        $data = ['decision' => 'upheld', 'reason' => 'Décision de recette motivée'];
        $this->post($decision, $data)->assertRedirect($url);
        $this->post($decision, $data)->assertConflict();
        $this->get($url)->assertOk()->assertDontSee('Message de recette');
        $this->get(route('moderation.reports', ['status' => 'upheld']))->assertOk()->assertSee('Message de recette');
        $this->assertDatabaseHas('reports', ['id' => $id, 'status' => 'upheld']);
        $this->assertDatabaseHas('audit_logs', ['subject_id' => $id, 'actor_id' => $moderator->id, 'action' => 'report.reviewed']);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->actingAs($buyer)->get(route('messages.show', $conversation->reference))
            ->assertOk()->assertSee('Message retiré par la modération.')->assertDontSee('Message de recette');
    }

    private function publishedListing(User $owner): Listing
    {
        $this->seed(CatalogSeeder::class);

        return Listing::forceCreate([
            'reference' => (string) Str::ulid(), 'creator_id' => $owner->id, 'owner_id' => $owner->id,
            'category_id' => Category::where('slug', 'mobilier')->value('id'),
            'location_id' => Location::where('slug', 'libreville')->value('id'),
            'title' => 'Mobilier de recette', 'description' => 'Annonce fictive de recette.',
            'transaction_type' => 'sale', 'currency' => 'XAF', 'price' => 1000,
            'status' => 'published', 'published_at' => now()->subMinute(), 'expires_at' => now()->addDay(),
        ]);
    }
}
