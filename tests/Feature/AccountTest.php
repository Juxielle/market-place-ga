<?php

namespace Tests\Feature;

use App\Livewire\AccountSessions;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_verification_and_logout(): void
    {
        Notification::fake();

        $this->post(route('register'), [
            'name' => 'Compte de recette',
            'email' => 'recette@example.invalid',
            'password' => 'Test-local-2026!',
            'password_confirmation' => 'Test-local-2026!',
            'role' => 'super-admin',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'recette@example.invalid')->firstOrFail();
        $this->assertSame(['member'], $user->roles()->pluck('code')->all());
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));

        $signed = URL::temporarySignedRoute('verification.verify', now()->addMinutes(5), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
        $this->get($signed)->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get(route('dashboard'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'Test-local-2026!',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_backoffice_requires_a_verified_staff_account(): void
    {
        $this->get(route('backoffice'))->assertRedirect(route('login'));

        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', 'member')->firstOrFail());
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->get(route('backoffice'))->assertForbidden();
        $this->get(route('administration.overview'))->assertForbidden();

        $user->roles()->attach(Role::where('code', 'collector')->firstOrFail());
        $this->get(route('backoffice'))->assertOk();
        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_staff_login_lands_in_the_backoffice(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Test-local-2026!')]);
        $user->roles()->attach(Role::where('code', 'collector')->firstOrFail());

        $this->withSession(['url.intended' => route('favorites.index')])
            ->post(route('login'), [
                'email' => $user->email,
                'password' => 'Test-local-2026!',
            ])->assertRedirect(route('backoffice'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertForbidden();
        $this->get(route('favorites.index'))->assertForbidden();
        $this->get(route('owner.listings.index'))->assertForbidden();
        $this->get(route('messages.index'))->assertForbidden();
    }

    public function test_admin_can_be_provisioned_only_for_a_verified_account(): void
    {
        $user = User::factory()->unverified()->create();
        $command = 'marketplace:grant-admin';

        $this->artisan($command, ['email' => $user->email])->assertFailed();
        $this->assertFalse($user->hasPermission('access-backoffice'));

        $user->markEmailAsVerified();
        $this->artisan($command, ['email' => $user->email])->assertSuccessful();
        $this->artisan($command, ['email' => $user->email])->assertSuccessful();
        $this->assertSame(['admin'], $user->roles()->pluck('code')->all());
    }

    public function test_session_revocation_requires_password_and_keeps_the_current_session(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['password' => Hash::make('Mot-de-passe-test!')]);
        $this->actingAs($user);
        $current = session()->getId();
        foreach ([$current, 'other-session'] as $id) {
            DB::table('sessions')->insert([
                'id' => $id,
                'user_id' => $user->id,
                'payload' => base64_encode(serialize([])),
                'last_activity' => time(),
            ]);
        }

        Livewire::test(AccountSessions::class)
            ->set('password', 'Mot-de-passe-incorrect')
            ->call('revokeOtherSessions')
            ->assertHasErrors(['password' => 'current_password']);

        $this->assertDatabaseHas('sessions', ['id' => 'other-session']);

        Livewire::test(AccountSessions::class)
            ->set('password', 'Mot-de-passe-test!')
            ->call('revokeOtherSessions')
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseMissing('sessions', ['id' => 'other-session']);
        $this->assertDatabaseHas('sessions', ['id' => $current]);
    }

    public function test_password_reset_uses_a_single_use_token(): void
    {
        $user = User::factory()->create();
        $credentials = [
            'email' => $user->email,
            'token' => Password::createToken($user),
            'password' => 'Nouveau-test-2026!',
            'password_confirmation' => 'Nouveau-test-2026!',
        ];

        $this->post(route('password.update'), $credentials)->assertRedirect(route('login'));
        $this->post(route('password.update'), $credentials)->assertSessionHasErrors('email');
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => $credentials['password'],
        ])->assertRedirect(route('dashboard'));
    }
}
