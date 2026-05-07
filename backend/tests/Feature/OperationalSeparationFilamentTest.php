<?php

namespace Tests\Feature;

use App\Filament\Resources\Agents\AgentProfileResource;
use App\Filament\Resources\Coordinators\CoordinatorProfileResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\AgentProfile;
use App\Models\Company;
use App\Models\CoordinatorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OperationalSeparationFilamentTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_resource_only_lists_administrative_accounts(): void
    {
        $this->seedRoles();

        $company = Company::query()->create([
            'name' => 'Empresa A',
            'slug' => 'empresa-a',
            'is_active' => true,
        ]);

        $superAdmin = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'super@test.local',
            'username' => 'super',
            'phone' => '900100001',
            'password' => 'password',
            'is_active' => true,
        ]);
        $superAdmin->assignRole('super_admin');

        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin@test.local',
            'username' => 'admin',
            'phone' => '900100002',
            'password' => 'password',
            'is_active' => true,
        ]);
        $admin->assignRole('admin');

        $agentUser = User::query()->create([
            'name' => 'Agente',
            'email' => 'agent@test.local',
            'username' => 'agent',
            'phone' => '900100003',
            'password' => 'password',
            'is_active' => true,
        ]);
        $agentUser->assignRole('agent');
        AgentProfile::query()->create([
            'user_id' => $agentUser->id,
            'company_id' => $company->id,
            'code' => 'AG-001',
            'is_active' => true,
        ]);

        $coordUser = User::query()->create([
            'name' => 'Coordinador',
            'email' => 'coord@test.local',
            'username' => 'coord',
            'phone' => '900100004',
            'password' => 'password',
            'is_active' => true,
        ]);
        $coordUser->assignRole('coordinator');
        CoordinatorProfile::query()->create([
            'user_id' => $coordUser->id,
            'company_id' => $company->id,
            'code' => 'CO-001',
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin);

        $records = UserResource::getEloquentQuery()->get();

        $this->assertCount(2, $records);
        $this->assertTrue($records->contains('email', 'super@test.local'));
        $this->assertTrue($records->contains('email', 'admin@test.local'));
        $this->assertFalse($records->contains('email', 'agent@test.local'));
        $this->assertFalse($records->contains('email', 'coord@test.local'));
    }

    public function test_operational_resources_expose_agents_and_coordinators_separately(): void
    {
        $this->seedRoles();

        $company = Company::query()->create([
            'name' => 'Empresa A',
            'slug' => 'empresa-a',
            'is_active' => true,
        ]);

        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin2@test.local',
            'username' => 'admin2',
            'phone' => '900100005',
            'password' => 'password',
            'is_active' => true,
        ]);
        $admin->assignRole('admin');

        $agentUser = User::query()->create([
            'name' => 'Agente',
            'email' => 'agent2@test.local',
            'username' => 'agent2',
            'phone' => '900100006',
            'password' => 'password',
            'is_active' => true,
        ]);
        $agentUser->assignRole('agent');
        AgentProfile::query()->create([
            'user_id' => $agentUser->id,
            'company_id' => $company->id,
            'code' => 'AG-002',
            'is_active' => true,
        ]);

        $coordUser = User::query()->create([
            'name' => 'Coordinador',
            'email' => 'coord2@test.local',
            'username' => 'coord2',
            'phone' => '900100007',
            'password' => 'password',
            'is_active' => true,
        ]);
        $coordUser->assignRole('coordinator');
        CoordinatorProfile::query()->create([
            'user_id' => $coordUser->id,
            'company_id' => $company->id,
            'code' => 'CO-002',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        $this->assertSame(1, AgentProfileResource::getEloquentQuery()->count());
        $this->assertSame(1, CoordinatorProfileResource::getEloquentQuery()->count());
    }

    private function seedRoles(): void
    {
        foreach ([
            'super_admin',
            'admin',
            'admin_empresa',
            'jefe_operaciones',
            'coordinator',
            'coordinador_zonal',
            'coordinador_campo',
            'agent',
        ] as $roleName) {
            Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }
    }
}
