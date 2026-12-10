<?php

namespace Tests\Feature\Api\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_users(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        User::factory()->count(3)->create();

        $response = $this->getJson('/api/admin/users');

        $response->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'email', 'role', 'created_at']]]);
    }

    public function test_non_admin_cannot_list_users(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->getJson('/api/admin/users');

        $response->assertForbidden();
    }

    public function test_admin_can_view_user_details(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $user = User::factory()->create();

        $response = $this->getJson("/api/admin/users/{$user->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', $user->name)
            ->assertJsonStructure(['data' => ['id', 'name', 'email', 'cpf', 'cep', 'role', 'created_at']]);
    }

    public function test_admin_can_update_user(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $user = User::factory()->create();

        $response = $this->putJson("/api/admin/users/{$user->id}", [
            'name' => 'Joao Atualizado',
            'email' => 'joao.atualizado@example.com',
            'cpf' => '123.456.789-00',
            'cep' => '89200-000',
            'role' => 'moderador',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Joao Atualizado')
            ->assertJsonPath('data.email', 'joao.atualizado@example.com')
            ->assertJsonPath('data.role', 'moderador');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Joao Atualizado',
            'email' => 'joao.atualizado@example.com',
            'cpf' => '123.456.789-00',
            'cep' => '89200-000',
        ]);
    }

    public function test_update_user_requires_valid_role(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $user = User::factory()->create();

        $response = $this->putJson("/api/admin/users/{$user->id}", [
            'name' => 'Teste',
            'email' => 'teste@example.com',
            'role' => 'inexistente',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    public function test_guest_cannot_view_user_details(): void
    {
        $user = User::factory()->create();

        $this->getJson("/api/admin/users/{$user->id}")->assertUnauthorized();
    }

    public function test_guest_cannot_list_users(): void
    {
        $response = $this->getJson('/api/admin/users');

        $response->assertUnauthorized();
    }
}
