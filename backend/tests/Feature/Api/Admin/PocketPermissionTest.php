<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PocketPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_pocket_permissions_are_seeded(): void
    {
        $this->assertDatabaseHas('permissions', [
            'slug' => 'pocket.access',
            'group' => 'pocket',
        ]);
        $this->assertDatabaseHas('permissions', [
            'slug' => 'pocket.manage',
            'group' => 'pocket',
        ]);
    }

    public function test_admin_role_has_pocket_access(): void
    {
        $admin = Role::where('slug', 'admin')->firstOrFail();

        $this->assertTrue($admin->hasPermission('pocket.access'));
        $this->assertTrue($admin->hasPermission('pocket.manage'));
    }

    public function test_login_returns_permissions_including_pocket_for_admin(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['user' => ['permissions']]);

        $permissions = $response->json('user.permissions');
        $this->assertContains('pocket.access', $permissions);
        $this->assertContains('pocket.manage', $permissions);
    }

    public function test_user_without_pocket_permission_has_empty_or_without_pocket(): void
    {
        $user = User::factory()->withRole('user')->create([
            'email' => 'user@example.com',
        ]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/user');

        $response->assertOk();
        $permissions = $response->json('permissions') ?? [];
        $this->assertNotContains('pocket.access', $permissions);
    }

    public function test_profile_returns_permissions(): void
    {
        $user = User::factory()->admin()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/user');

        $response->assertOk()
            ->assertJsonStructure(['permissions']);

        $this->assertContains('pocket.access', $response->json('permissions'));
    }

    public function test_role_can_be_assigned_pocket_permissions(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $pocketIds = Permission::where('group', 'pocket')->pluck('id')->toArray();

        $response = $this->postJson('/api/admin/roles', [
            'name' => 'Operador Pocket',
            'description' => 'Acesso ao EV Pocket',
            'permissions' => $pocketIds,
        ]);

        $response->assertCreated();
        $role = Role::where('slug', 'operador-pocket')->firstOrFail();
        $this->assertTrue($role->hasPermission('pocket.access'));
    }
}
