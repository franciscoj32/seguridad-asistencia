<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiCompatibilitySmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_and_v3_endpoints_can_coexist(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@seguridad.test')->firstOrFail();
        $agent = User::query()->where('email', 'agente1@seguridad.test')->firstOrFail();

        $this->postJson('/api/login', [
            'login' => 'admin@seguridad.test',
            'password' => 'password',
            'device_name' => 'feature-test-admin',
        ])->assertOk()->assertJsonStructure([
            'message',
            'token',
            'user' => ['email', 'roles'],
        ]);

        $this->postJson('/api/login', [
            'login' => 'agente1@seguridad.test',
            'password' => 'password',
            'device_name' => 'feature-test-agent',
        ])->assertOk()->assertJsonStructure([
            'message',
            'token',
            'user' => ['email', 'roles'],
        ]);

        Sanctum::actingAs($agent);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'agente1@seguridad.test');

        $this->getJson('/api/agent/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'assignment',
                'last_attendance',
                'has_open_check_in',
            ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/work-points')
            ->assertOk()
            ->assertJsonPath('total', 3);

        $this->getJson('/api/v3/sites')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/v3/posts')
            ->assertOk()
            ->assertJsonPath('meta.total', 3);
    }

    public function test_filament_login_page_loads(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/admin/login')
            ->assertOk();
    }
}
