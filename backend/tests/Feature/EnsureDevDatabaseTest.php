<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class EnsureDevDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_ensure_dev_seeds_when_users_missing(): void
    {
        // TestCase já seedou roles; removemos usuários para simular DB incompleto.
        User::query()->delete();
        $this->assertSame(0, User::count());

        $exit = Artisan::call('eventverse:ensure-dev');

        $this->assertSame(0, $exit);
        $this->assertTrue(User::where('email', 'admin@eventverse.com')->exists());
        $this->assertTrue(User::where('email', 'user@example.com')->exists());
        $this->assertGreaterThan(0, Role::count());
    }

    public function test_ensure_dev_is_idempotent_when_healthy(): void
    {
        Artisan::call('db:seed', ['--force' => true]);
        $before = User::count();

        $exit = Artisan::call('eventverse:ensure-dev');

        $this->assertSame(0, $exit);
        $this->assertSame($before, User::count());
    }
}
