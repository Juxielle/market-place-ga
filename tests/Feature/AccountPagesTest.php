<?php

namespace Tests\Feature;

use Tests\TestCase;

class AccountPagesTest extends TestCase
{
    public function test_guest_account_forms_render(): void
    {
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
        $this->get(route('password.request'))->assertOk();
        $this->get(route('password.reset', [
            'token' => 'test-token',
            'email' => 'recette@example.invalid',
        ]))->assertOk()->assertSee('value="recette@example.invalid"', false);
    }
}
