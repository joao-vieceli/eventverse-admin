<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContextAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_accepts_admin_and_rejects_customer(): void
    {
        User::factory()->withRole('user')->create(['email' => 'cliente@example.com', 'password' => 'password123']);
        User::factory()->admin()->create(['email' => 'admin@example.com', 'password' => 'password123']);

        $this->postJson('/api/admin/auth/login', ['email' => 'admin@example.com', 'password' => 'password123'])
            ->assertOk()->assertJsonPath('user.role', 'admin');
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'admin-auth']);

        $this->postJson('/api/admin/auth/login', ['email' => 'cliente@example.com', 'password' => 'password123'])
            ->assertForbidden();
    }

    public function test_admin_has_no_public_register(): void
    {
        $this->postJson('/api/admin/auth/register', [
            'name' => 'Invasor', 'email' => 'x@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }
}
