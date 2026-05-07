<?php

namespace Tests\Feature;

use App\Filament\Resources\Agents\AgentProfileResource;
use App\Filament\Resources\AttendanceRecords\AttendanceRecordResource;
use App\Filament\Resources\Posts\PostResource;
use App\Models\AgentAssignment;
use App\Models\AgentProfile;
use App\Models\AttendanceRecord;
use App\Models\Company;
use App\Models\CoordinatorProfile;
use App\Models\CoordinatorScopeAssignment;
use App\Models\Post;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkPoint;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CoordinatorOperationalVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_with_zone_coverage_only_sees_posts_agents_and_attendance_from_that_zone(): void
    {
        $fixture = $this->createVisibilityFixture(CoordinatorScopeAssignment::SCOPE_TYPE_ZONE);

        $this->actingAs($fixture['coordinatorUser']);

        $this->assertSame(2, PostResource::getEloquentQuery()->count());
        $this->assertSame(2, AgentProfileResource::getEloquentQuery()->count());
        $this->assertSame(2, AttendanceRecordResource::getEloquentQuery()->count());

        Sanctum::actingAs($fixture['coordinatorUser']);

        $this->getJson('/api/coordinator/attendance')
            ->assertOk()
            ->assertJsonPath('total', 2);
    }

    public function test_coordinator_with_site_coverage_only_sees_posts_from_that_site(): void
    {
        $fixture = $this->createVisibilityFixture(CoordinatorScopeAssignment::SCOPE_TYPE_SITE);

        $this->actingAs($fixture['coordinatorUser']);

        $this->assertSame(1, PostResource::getEloquentQuery()->count());
        $this->assertSame(1, AgentProfileResource::getEloquentQuery()->count());
        $this->assertSame(1, AttendanceRecordResource::getEloquentQuery()->count());
    }

    public function test_coordinator_with_post_coverage_only_sees_that_post(): void
    {
        $fixture = $this->createVisibilityFixture(CoordinatorScopeAssignment::SCOPE_TYPE_POST);

        $this->actingAs($fixture['coordinatorUser']);

        $this->assertSame(1, PostResource::getEloquentQuery()->count());
        $this->assertSame($fixture['coveredPost']->id, PostResource::getEloquentQuery()->firstOrFail()->id);
        $this->assertSame(1, AgentProfileResource::getEloquentQuery()->count());
        $this->assertSame(1, AttendanceRecordResource::getEloquentQuery()->count());
    }

    public function test_admin_empresa_sees_all_operational_records_within_company(): void
    {
        $fixture = $this->createVisibilityFixture(CoordinatorScopeAssignment::SCOPE_TYPE_POST);

        $adminEmpresa = User::query()->create([
            'name' => 'Admin Empresa',
            'email' => 'admin.empresa.visibility@test.local',
            'username' => 'admin-empresa-visibility',
            'phone' => '900410001',
            'password' => 'password',
            'is_active' => true,
        ]);
        $adminEmpresa->assignRole('admin_empresa');
        CoordinatorProfile::query()->create([
            'user_id' => $adminEmpresa->id,
            'company_id' => $fixture['company']->id,
            'code' => 'ADM-VIS',
            'is_active' => true,
        ]);

        $this->actingAs($adminEmpresa);

        $this->assertSame(3, PostResource::getEloquentQuery()->count());
        $this->assertSame(3, AgentProfileResource::getEloquentQuery()->count());
        $this->assertSame(3, AttendanceRecordResource::getEloquentQuery()->count());
    }

    public function test_super_admin_sees_all_operational_records_globally(): void
    {
        $fixture = $this->createVisibilityFixture(CoordinatorScopeAssignment::SCOPE_TYPE_POST, true);

        $superAdmin = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'super.visibility@test.local',
            'username' => 'super-visibility',
            'phone' => '900410002',
            'password' => 'password',
            'is_active' => true,
        ]);
        $superAdmin->assignRole('super_admin');

        $this->actingAs($superAdmin);

        $this->assertSame(4, PostResource::getEloquentQuery()->count());
        $this->assertSame(4, AgentProfileResource::getEloquentQuery()->count());
        $this->assertSame(4, AttendanceRecordResource::getEloquentQuery()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function createVisibilityFixture(string $scopeType, bool $withExternalCompany = false): array
    {
        $this->seedRoles();

        $company = Company::query()->create([
            'name' => 'Empresa Demo',
            'slug' => 'empresa-demo',
            'is_active' => true,
        ]);

        $zoneNorth = Zone::query()->create([
            'company_id' => $company->id,
            'code' => 'ZN',
            'name' => 'Zona Norte',
            'is_active' => true,
        ]);
        $zoneSouth = Zone::query()->create([
            'company_id' => $company->id,
            'code' => 'ZS',
            'name' => 'Zona Sur',
            'is_active' => true,
        ]);

        $siteNorth = Site::query()->create([
            'company_id' => $company->id,
            'zone_id' => $zoneNorth->id,
            'code' => 'SITE-N',
            'name' => 'Sede Norte',
            'type' => 'base',
            'origin' => 'real',
            'is_active' => true,
        ]);
        $siteSouth = Site::query()->create([
            'company_id' => $company->id,
            'zone_id' => $zoneSouth->id,
            'code' => 'SITE-S',
            'name' => 'Sede Sur',
            'type' => 'base',
            'origin' => 'real',
            'is_active' => true,
        ]);

        $northGatePoint = WorkPoint::query()->create([
            'company_id' => $company->id,
            'name' => 'Legacy Acceso Norte',
            'type' => 'building',
            'address' => 'Direccion Norte 1',
            'latitude' => -12.1000000,
            'longitude' => -77.0000000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);
        $northTowerPoint = WorkPoint::query()->create([
            'company_id' => $company->id,
            'name' => 'Legacy Torre Norte',
            'type' => 'building',
            'address' => 'Direccion Norte 2',
            'latitude' => -12.1001000,
            'longitude' => -77.0001000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);
        $southGatePoint = WorkPoint::query()->create([
            'company_id' => $company->id,
            'name' => 'Legacy Acceso Sur',
            'type' => 'building',
            'address' => 'Direccion Sur',
            'latitude' => -12.2000000,
            'longitude' => -77.1000000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);

        $postNorthGate = Post::query()->create([
            'company_id' => $company->id,
            'site_id' => $siteNorth->id,
            'zone_id' => $zoneNorth->id,
            'legacy_work_point_id' => $northGatePoint->id,
            'code' => 'POST-N1',
            'name' => 'Acceso Norte',
            'type' => 'gate',
            'latitude' => -12.1000000,
            'longitude' => -77.0000000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);
        $postNorthTower = Post::query()->create([
            'company_id' => $company->id,
            'site_id' => $siteNorth->id,
            'zone_id' => $zoneNorth->id,
            'legacy_work_point_id' => $northTowerPoint->id,
            'code' => 'POST-N2',
            'name' => 'Torre Norte',
            'type' => 'tower',
            'latitude' => -12.1001000,
            'longitude' => -77.0001000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);
        $postSouthGate = Post::query()->create([
            'company_id' => $company->id,
            'site_id' => $siteSouth->id,
            'zone_id' => $zoneSouth->id,
            'legacy_work_point_id' => $southGatePoint->id,
            'code' => 'POST-S1',
            'name' => 'Acceso Sur',
            'type' => 'gate',
            'latitude' => -12.2000000,
            'longitude' => -77.1000000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);

        $coordinatorUser = User::query()->create([
            'name' => 'Coordinador Scope',
            'email' => 'coordinator.scope@test.local',
            'username' => 'coordinator-scope',
            'phone' => '900410010',
            'password' => 'password',
            'is_active' => true,
        ]);
        $coordinatorUser->assignRole('coordinator');

        $coordinatorProfile = CoordinatorProfile::query()->create([
            'user_id' => $coordinatorUser->id,
            'company_id' => $company->id,
            'code' => 'CO-SCOPE',
            'is_active' => true,
        ]);

        $coveredPost = match ($scopeType) {
            CoordinatorScopeAssignment::SCOPE_TYPE_ZONE => $postNorthGate,
            CoordinatorScopeAssignment::SCOPE_TYPE_SITE => $postSouthGate,
            CoordinatorScopeAssignment::SCOPE_TYPE_POST => $postNorthTower,
            default => $postNorthGate,
        };

        CoordinatorScopeAssignment::query()->create([
            'company_id' => $company->id,
            'coordinator_id' => $coordinatorProfile->id,
            'scope_type' => $scopeType,
            'zone_id' => $scopeType === CoordinatorScopeAssignment::SCOPE_TYPE_ZONE ? $zoneNorth->id : null,
            'site_id' => $scopeType === CoordinatorScopeAssignment::SCOPE_TYPE_SITE ? $siteSouth->id : null,
            'post_id' => $scopeType === CoordinatorScopeAssignment::SCOPE_TYPE_POST ? $postNorthTower->id : null,
            'starts_at' => now()->subHour(),
            'assignment_status' => CoordinatorScopeAssignment::STATUS_VIGENTE,
        ]);

        $agentNorthGate = $this->createAgentWithOperationalData($company, 'agent-ng@test.local', 'agent-ng', 'AG-NG', $northGatePoint->id);
        $agentNorthTower = $this->createAgentWithOperationalData($company, 'agent-nt@test.local', 'agent-nt', 'AG-NT', $northTowerPoint->id);
        $agentSouthGate = $this->createAgentWithOperationalData($company, 'agent-sg@test.local', 'agent-sg', 'AG-SG', $southGatePoint->id);

        if ($withExternalCompany) {
            $otherCompany = Company::query()->create([
                'name' => 'Empresa Externa',
                'slug' => 'empresa-externa',
                'is_active' => true,
            ]);
            $otherZone = Zone::query()->create([
                'company_id' => $otherCompany->id,
                'code' => 'ZE',
                'name' => 'Zona Externa',
                'is_active' => true,
            ]);
            $otherSite = Site::query()->create([
                'company_id' => $otherCompany->id,
                'zone_id' => $otherZone->id,
                'code' => 'SITE-E',
                'name' => 'Sede Externa',
                'type' => 'base',
                'origin' => 'real',
                'is_active' => true,
            ]);
            $otherPoint = WorkPoint::query()->create([
                'company_id' => $otherCompany->id,
                'name' => 'Legacy Externo',
                'type' => 'building',
                'address' => 'Direccion Externa',
                'latitude' => -12.3000000,
                'longitude' => -77.2000000,
                'allowed_radius_meters' => 50,
                'is_active' => true,
            ]);
            Post::query()->create([
                'company_id' => $otherCompany->id,
                'site_id' => $otherSite->id,
                'zone_id' => $otherZone->id,
                'legacy_work_point_id' => $otherPoint->id,
                'code' => 'POST-E1',
                'name' => 'Acceso Externo',
                'type' => 'gate',
                'latitude' => -12.3000000,
                'longitude' => -77.2000000,
                'allowed_radius_meters' => 50,
                'is_active' => true,
            ]);
            $this->createAgentWithOperationalData($otherCompany, 'agent-ex@test.local', 'agent-ex', 'AG-EX', $otherPoint->id);
        }

        return compact(
            'company',
            'coordinatorUser',
            'coordinatorProfile',
            'coveredPost',
            'agentNorthGate',
            'agentNorthTower',
            'agentSouthGate'
        );
    }

    private function createAgentWithOperationalData(Company $company, string $email, string $username, string $code, int $workPointId): AgentProfile
    {
        $user = User::query()->create([
            'name' => 'Agente '.strtoupper($code),
            'email' => $email,
            'username' => $username,
            'phone' => fake()->numerify('90041####'),
            'password' => 'password',
            'is_active' => true,
        ]);
        $user->assignRole('agent');

        $profile = AgentProfile::query()->create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'code' => $code,
            'is_active' => true,
        ]);

        AgentAssignment::query()->create([
            'agent_id' => $user->id,
            'work_point_id' => $workPointId,
            'coordinator_id' => null,
            'shift_id' => null,
            'assigned_from' => now()->subHour(),
            'assigned_until' => now()->addHour(),
            'is_active' => true,
            'notes' => 'Asignacion vigente de prueba',
            'created_by_user_id' => null,
        ]);

        AttendanceRecord::query()->create([
            'agent_id' => $user->id,
            'work_point_id' => $workPointId,
            'shift_id' => null,
            'type' => 'check_in',
            'marked_at' => now()->subMinutes(30),
            'latitude' => -12.1000000,
            'longitude' => -77.0000000,
            'distance_meters' => 5,
            'status' => 'valid',
            'source' => 'mobile_app',
            'marked_by_user_id' => null,
            'reason' => null,
            'device_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Feature test',
        ]);

        return $profile;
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
