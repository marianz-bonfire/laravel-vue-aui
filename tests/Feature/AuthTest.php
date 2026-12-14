<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_username_or_email(): void
    {
        $user = User::factory()->create(['username' => 'jane', 'email' => 'jane@example.com']);

        $this->postJson('/login', ['username' => 'jane', 'password' => 'password'])
            ->assertOk()->assertJsonPath('redirect', route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->postJson('/login', ['username' => 'jane@example.com', 'password' => 'password'])->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rejects_bad_credentials_and_inactive_users(): void
    {
        User::factory()->create(['username' => 'jane']);
        User::factory()->inactive()->create(['username' => 'off']);

        $this->postJson('/login', ['username' => 'jane', 'password' => 'wrong'])->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->postJson('/login', ['username' => 'off', 'password' => 'password'])->assertUnprocessable();
        $this->assertGuest();
    }
}
