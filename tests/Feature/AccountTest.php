<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['password' => 'old-password']);
        $this->actingAs($this->user);
    }

    private function addSession(string $id, User $user, string $agent = 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0 Safari/537.36'): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $user->id,
            'ip_address' => '10.0.0.1',
            'user_agent' => $agent,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $this->putJson(route('api.account.password'), [
            'current_password' => 'wrong',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->putJson(route('api.account.password'), [
            'current_password' => 'old-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'mismatch',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_password_change_signs_out_other_sessions(): void
    {
        $this->addSession('other-device', $this->user);

        $this->putJson(route('api.account.password'), [
            'current_password' => 'old-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertNoContent();

        $this->assertTrue(Hash::check('new-password-123', $this->user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
    }

    public function test_sessions_are_listed_with_opaque_ids_and_can_be_revoked(): void
    {
        $stranger = User::factory()->create();
        $this->addSession('raw-session-id', $this->user);
        $this->addSession('second-session-id', $this->user, 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Safari/604.1');
        $this->addSession('stranger-session', $stranger);

        $sessions = $this->getJson(route('api.account.sessions.index'))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonMissing(['id' => 'raw-session-id'])
            ->json();

        $this->assertEqualsCanonicalizing(['Windows', 'iOS'], array_column($sessions, 'platform'));

        $chrome = collect($sessions)->firstWhere('platform', 'Windows');
        $this->assertSame('Chrome', $chrome['browser']);

        $this->deleteJson(route('api.account.sessions.destroy', ['session' => $chrome['id']]))->assertNoContent();
        $this->assertDatabaseMissing('sessions', ['id' => 'raw-session-id']);

        // Unknown (or another user's) session ids are not found.
        $this->deleteJson(route('api.account.sessions.destroy', ['session' => 'stranger-session']))->assertNotFound();

        $this->deleteJson(route('api.account.sessions.destroy-others'))->assertNoContent();
        $this->assertDatabaseMissing('sessions', ['id' => 'second-session-id']);
        $this->assertDatabaseHas('sessions', ['id' => 'stranger-session']);
    }

    public function test_profile_is_edited_through_the_users_endpoint(): void
    {
        $this->patchJson(route('api.users.update', $this->user), ['first_name' => 'Renamed', 'email' => $this->user->email])
            ->assertOk()
            ->assertJsonPath('name', "Renamed {$this->user->last_name}")
            ->assertJsonPath('avatar_url', $this->user->avatar_url);
    }

    public function test_dashboard_describes_its_cards(): void
    {
        $this->getJson(route('api.dashboard'))
            ->assertOk()
            ->assertJsonPath('users_total', User::count())
            ->assertJsonStructure(['cards' => [['key', 'label', 'value', 'icon', 'appearance']], 'departments', 'recent']);
    }
}
