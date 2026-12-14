<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Level;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_lookups_come_from_the_database(): void
    {
        $this->getJson('/api/lookups')
            ->assertOk()
            ->assertJsonCount(Department::count(), 'departments')
            ->assertJsonCount(Level::count(), 'levels')
            ->assertJsonStructure(['appearances' => [['value', 'label']], 'genders', 'countries', 'positions', 'statuses']);
    }

    public function test_users_index_searches_filters_sorts_and_paginates(): void
    {
        $this->getJson('/api/users?per_page=10')->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', User::count());

        $this->getJson('/api/users?search=admin@example.com')->assertJsonPath('meta.total', 1);

        $inactive = User::where('status', false)->count();
        $this->getJson('/api/users?filters[status][]=0')->assertJsonPath('meta.total', $inactive);

        $response = $this->getJson('/api/users?sort[0][field]=email&sort[0][order]=desc&per_page=100')->json('data');
        $emails = array_column($response, 'email');
        $sorted = $emails;
        rsort($sorted, SORT_STRING);
        $this->assertSame($sorted, $emails);

        // Unknown sort fields / filters are ignored instead of reaching SQL.
        $this->getJson('/api/users?sort[0][field]=password&sort[0][order]=asc&filters[password]=x')->assertOk();
    }

    public function test_user_crud_and_bulk_delete(): void
    {
        $position = Position::first();

        $id = $this->postJson('/api/users', [
            'username' => 'new.user', 'first_name' => 'New', 'last_name' => 'User', 'email' => 'new@example.com',
            'password' => 'secret123', 'department_id' => $position->department_id, 'position_id' => $position->id,
        ])->assertCreated()->assertJsonPath('department.id', $position->department_id)->json('id');

        $this->patchJson("/api/users/{$id}", ['status' => false])->assertOk()->assertJsonPath('status', false);

        // A position from another department is rejected.
        $other = Position::where('department_id', '!=', $position->department_id)->first();
        $this->patchJson("/api/users/{$id}", ['position_id' => $other->id])->assertJsonValidationErrors('position_id');

        $this->deleteJson("/api/users/{$this->admin->id}")->assertUnprocessable();
        $this->deleteJson('/api/users', ['ids' => [$id, $this->admin->id]])->assertJsonPath('deleted', 1);
        $this->assertModelExists($this->admin);
    }

    public function test_department_level_and_position_crud(): void
    {
        $dept = $this->postJson('/api/departments', ['code' => 'QA', 'name' => 'Quality', 'appearance' => 'success'])
            ->assertCreated()->json();
        $this->postJson('/api/departments', ['code' => 'QA', 'name' => 'Other', 'appearance' => 'nope'])
            ->assertJsonValidationErrors(['code', 'appearance']);

        $level = $this->postJson('/api/levels', ['name' => 'Principal', 'rank' => 60, 'appearance' => 'help'])->assertCreated()->json();
        $position = $this->postJson('/api/positions', ['title' => 'QA Principal', 'department_id' => $dept['id'], 'level_id' => $level['id']])
            ->assertCreated()->assertJsonPath('level.name', 'Principal')->json();

        $this->putJson("/api/levels/{$level['id']}", ['name' => 'Staff', 'rank' => 60, 'appearance' => 'help'])->assertJsonPath('name', 'Staff');
        $this->deleteJson("/api/levels/{$level['id']}")->assertNoContent();
        $this->assertNull(Position::find($position['id'])->level_id);

        $this->deleteJson("/api/departments/{$dept['id']}")->assertNoContent();
        $this->assertDatabaseMissing('positions', ['id' => $position['id']]);
    }
}
