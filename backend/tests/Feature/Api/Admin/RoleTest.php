<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_roles(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->getJson('/api/admin/roles');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'name', 'slug', 'description', 'is_system', 'permissions', 'users_count']],
            ]);
    }

    public function test_admin_can_create_role(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $permissions = Permission::where('group', 'events')->pluck('id')->toArray();

        $response = $this->postJson('/api/admin/roles', [
            'name' => 'Editor de Eventos',
            'description' => 'Pode gerenciar eventos',
            'permissions' => $permissions,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Editor de Eventos')
            ->assertJsonPath('data.slug', 'editor-de-eventos')
            ->assertJsonPath('data.is_system', false);

        $this->assertDatabaseHas('roles', ['slug' => 'editor-de-eventos']);
    }

    public function test_admin_can_update_role(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $role = Role::create(['name' => 'Test Role', 'slug' => 'test-role', 'description' => 'test']);
        $permissions = Permission::where('group', 'events')->pluck('id')->toArray();

        $response = $this->putJson("/api/admin/roles/{$role->id}", [
            'name' => 'Updated Role',
            'description' => 'updated',
            'permissions' => $permissions,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Updated Role')
            ->assertJsonPath('data.slug', 'updated-role');
    }

    public function test_cannot_update_system_role_slug(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $adminRole = Role::where('slug', 'admin')->first();

        $response = $this->putJson("/api/admin/roles/{$adminRole->id}", [
            'name' => 'Super Admin',
            'description' => 'Updated admin',
            'permissions' => Permission::pluck('id')->toArray(),
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('roles', ['id' => $adminRole->id, 'slug' => 'admin']);
    }

    public function test_admin_can_delete_non_system_role_without_users(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $role = Role::create(['name' => 'Temp', 'slug' => 'temp', 'description' => 'temp']);

        $response = $this->deleteJson("/api/admin/roles/{$role->id}");

        $response->assertNoContent();
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_cannot_delete_system_role(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $adminRole = Role::where('slug', 'admin')->first();

        $response = $this->deleteJson("/api/admin/roles/{$adminRole->id}");

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Não é possível excluir uma role do sistema.');
    }

    public function test_cannot_delete_role_with_users(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $role = Role::create(['name' => 'Custom', 'slug' => 'custom', 'description' => 'custom']);
        $user = User::factory()->create();
        $user->roleRelation()->associate($role);
        $user->save();

        $response = $this->deleteJson("/api/admin/roles/{$role->id}");

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Não é possível excluir uma role que possui usuários. Reatribua os usuários primeiro.');
    }

    public function test_non_admin_cannot_access_roles(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/admin/roles')->assertForbidden();
        $this->postJson('/api/admin/roles', ['name' => 'X'])->assertForbidden();
    }

    public function test_guest_cannot_access_roles(): void
    {
        $this->getJson('/api/admin/roles')->assertUnauthorized();
    }

    public function test_create_role_validation(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->postJson('/api/admin/roles', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_admin_can_list_permissions(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->getJson('/api/admin/permissions');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'name', 'slug', 'group']],
            ]);
    }
}
