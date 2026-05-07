<?php

namespace Tests\Feature;

use App\Filament\Resources\Incidents\IncidentResource;
use App\Models\AgentAssignment;
use App\Models\AgentProfile;
use App\Models\Company;
use App\Models\CoordinatorProfile;
use App\Models\CoordinatorScopeAssignment;
use App\Models\Incident;
use App\Models\Post;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkPoint;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class IncidentTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_can_create_incident_within_coverage(): void
    {
        $fixture = $this->createFixture();

        $incident = Incident::query()->create([
            'company_id' => $fixture['company']->id,
            'reporter_user_id' => $fixture['coordinatorUser']->id,
            'site_id' => $fixture['siteNorth']->id,
            'post_id' => $fixture['postNorth']->id,
            'type' => 'seguridad',
            'severity' => Incident::SEVERITY_HIGH,
            'occurred_at' => now(),
            'description' => 'Incidencia dentro de cobertura.',
            'status' => Incident::STATUS_OPEN,
        ]);

        $this->assertSame($fixture['coordinatorProfile']->id, $incident->coordinator_id);
    }

    public function test_coordinator_cannot_create_incident_outside_coverage(): void
    {
        $fixture = $this->createFixture();

        try {
            Incident::query()->create([
                'company_id' => $fixture['company']->id,
                'reporter_user_id' => $fixture['coordinatorUser']->id,
                'site_id' => $fixture['siteSouth']->id,
                'post_id' => $fixture['postSouth']->id,
                'type' => 'seguridad',
                'severity' => Incident::SEVERITY_HIGH,
                'occurred_at' => now(),
                'description' => 'Incidencia fuera de cobertura.',
                'status' => Incident::STATUS_OPEN,
            ]);

            $this->fail('Se esperaba ValidationException fuera de cobertura.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('post_id', $exception->errors());
        }
    }

    public function test_admin_empresa_sees_only_company_incidents_and_super_admin_sees_all(): void
    {
        $this->seedRoles();

        $fixtureA = $this->createFixture('empresa-a', 'Empresa A');
        $fixtureB = $this->createFixture('empresa-b', 'Empresa B');

        Incident::query()->create([
            'company_id' => $fixtureA['company']->id,
            'reporter_user_id' => $fixtureA['coordinatorUser']->id,
            'site_id' => $fixtureA['siteNorth']->id,
            'post_id' => $fixtureA['postNorth']->id,
            'type' => 'seguridad',
            'severity' => Incident::SEVERITY_MEDIUM,
            'occurred_at' => now(),
            'description' => 'Incidencia A',
            'status' => Incident::STATUS_OPEN,
        ]);
        Incident::query()->create([
            'company_id' => $fixtureB['company']->id,
            'reporter_user_id' => $fixtureB['coordinatorUser']->id,
            'site_id' => $fixtureB['siteNorth']->id,
            'post_id' => $fixtureB['postNorth']->id,
            'type' => 'equipo',
            'severity' => Incident::SEVERITY_LOW,
            'occurred_at' => now(),
            'description' => 'Incidencia B',
            'status' => Incident::STATUS_OPEN,
        ]);

        $adminEmpresa = User::query()->create([
            'name' => 'Admin Empresa',
            'email' => 'admin.incident@test.local',
            'username' => 'admin-incident',
            'phone' => '900610001',
            'password' => 'password',
            'is_active' => true,
        ]);
        $adminEmpresa->assignRole('admin_empresa');
        CoordinatorProfile::query()->create([
            'user_id' => $adminEmpresa->id,
            'company_id' => $fixtureA['company']->id,
            'code' => 'ADM-INC',
            'is_active' => true,
        ]);

        $this->actingAs($adminEmpresa);
        $this->assertSame(1, IncidentResource::getEloquentQuery()->count());

        $superAdmin = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'super.incident@test.local',
            'username' => 'super-incident',
            'phone' => '900610002',
            'password' => 'password',
            'is_active' => true,
        ]);
        $superAdmin->assignRole('super_admin');

        $this->actingAs($superAdmin);
        $this->assertSame(2, IncidentResource::getEloquentQuery()->count());
    }

    public function test_incident_with_post_from_other_company_fails(): void
    {
        $this->seedRoles();

        $fixtureA = $this->createFixture('empresa-a', 'Empresa A');
        $fixtureB = $this->createFixture('empresa-b', 'Empresa B');

        try {
            Incident::query()->create([
                'company_id' => $fixtureA['company']->id,
                'reporter_user_id' => $fixtureA['coordinatorUser']->id,
                'site_id' => $fixtureA['siteNorth']->id,
                'post_id' => $fixtureB['postNorth']->id,
                'type' => 'seguridad',
                'severity' => Incident::SEVERITY_HIGH,
                'occurred_at' => now(),
                'description' => 'Post de otra empresa.',
                'status' => Incident::STATUS_OPEN,
            ]);

            $this->fail('Se esperaba ValidationException por post de otra empresa.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('post_id', $exception->errors());
        }
    }

    public function test_incident_with_post_not_matching_site_fails(): void
    {
        $fixture = $this->createFixture();

        try {
            Incident::query()->create([
                'company_id' => $fixture['company']->id,
                'reporter_user_id' => $fixture['coordinatorUser']->id,
                'site_id' => $fixture['siteSouth']->id,
                'post_id' => $fixture['postNorth']->id,
                'type' => 'seguridad',
                'severity' => Incident::SEVERITY_HIGH,
                'occurred_at' => now(),
                'description' => 'Post no pertenece a la sede indicada.',
                'status' => Incident::STATUS_OPEN,
            ]);

            $this->fail('Se esperaba ValidationException por mismatch entre post y sede.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('post_id', $exception->errors());
        }
    }

    public function test_agent_can_create_incident_only_on_current_legacy_assignment_scope(): void
    {
        $fixture = $this->createFixture();

        $incident = Incident::query()->create([
            'company_id' => $fixture['company']->id,
            'reporter_user_id' => $fixture['agentUser']->id,
            'site_id' => $fixture['siteNorth']->id,
            'post_id' => $fixture['postNorth']->id,
            'type' => 'salud',
            'severity' => Incident::SEVERITY_MEDIUM,
            'occurred_at' => now(),
            'description' => 'Incidencia del agente en su puesto actual.',
            'status' => Incident::STATUS_OPEN,
        ]);

        $this->assertSame($fixture['agentUser']->id, $incident->agent_id);

        try {
            Incident::query()->create([
                'company_id' => $fixture['company']->id,
                'reporter_user_id' => $fixture['agentUser']->id,
                'site_id' => $fixture['siteSouth']->id,
                'post_id' => $fixture['postSouth']->id,
                'type' => 'salud',
                'severity' => Incident::SEVERITY_MEDIUM,
                'occurred_at' => now(),
                'description' => 'Incidencia del agente fuera de su puesto actual.',
                'status' => Incident::STATUS_OPEN,
            ]);

            $this->fail('Se esperaba ValidationException para agente fuera de su asignacion legacy.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('post_id', $exception->errors());
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function createFixture(string $slug = 'empresa-demo', string $name = 'Empresa Demo'): array
    {
        $this->seedRoles();

        $company = Company::query()->create([
            'name' => $name,
            'slug' => $slug,
            'is_active' => true,
        ]);

        $zoneNorth = Zone::query()->create([
            'company_id' => $company->id,
            'code' => 'ZN-'.$slug,
            'name' => 'Zona Norte '.$slug,
            'is_active' => true,
        ]);
        $zoneSouth = Zone::query()->create([
            'company_id' => $company->id,
            'code' => 'ZS-'.$slug,
            'name' => 'Zona Sur '.$slug,
            'is_active' => true,
        ]);

        $siteNorth = Site::query()->create([
            'company_id' => $company->id,
            'zone_id' => $zoneNorth->id,
            'code' => 'SITE-N-'.$slug,
            'name' => 'Sede Norte '.$slug,
            'type' => 'base',
            'origin' => 'real',
            'is_active' => true,
        ]);
        $siteSouth = Site::query()->create([
            'company_id' => $company->id,
            'zone_id' => $zoneSouth->id,
            'code' => 'SITE-S-'.$slug,
            'name' => 'Sede Sur '.$slug,
            'type' => 'base',
            'origin' => 'real',
            'is_active' => true,
        ]);

        $legacyNorth = WorkPoint::query()->create([
            'company_id' => $company->id,
            'name' => 'Legacy Norte '.$slug,
            'type' => 'building',
            'address' => 'Direccion Norte',
            'latitude' => -12.1000000,
            'longitude' => -77.0000000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);
        $legacySouth = WorkPoint::query()->create([
            'company_id' => $company->id,
            'name' => 'Legacy Sur '.$slug,
            'type' => 'building',
            'address' => 'Direccion Sur',
            'latitude' => -12.2000000,
            'longitude' => -77.1000000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);

        $postNorth = Post::query()->create([
            'company_id' => $company->id,
            'site_id' => $siteNorth->id,
            'zone_id' => $zoneNorth->id,
            'legacy_work_point_id' => $legacyNorth->id,
            'code' => 'POST-N-'.$slug,
            'name' => 'Post Norte '.$slug,
            'type' => 'gate',
            'latitude' => -12.1000000,
            'longitude' => -77.0000000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);
        $postSouth = Post::query()->create([
            'company_id' => $company->id,
            'site_id' => $siteSouth->id,
            'zone_id' => $zoneSouth->id,
            'legacy_work_point_id' => $legacySouth->id,
            'code' => 'POST-S-'.$slug,
            'name' => 'Post Sur '.$slug,
            'type' => 'gate',
            'latitude' => -12.2000000,
            'longitude' => -77.1000000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);

        $coordinatorUser = User::query()->create([
            'name' => 'Coordinador '.$slug,
            'email' => 'coord.'.$slug.'@test.local',
            'username' => 'coord-'.$slug,
            'phone' => fake()->numerify('90061####'),
            'password' => 'password',
            'is_active' => true,
        ]);
        $coordinatorUser->assignRole('coordinator');

        $coordinatorProfile = CoordinatorProfile::query()->create([
            'user_id' => $coordinatorUser->id,
            'company_id' => $company->id,
            'code' => 'CO-'.$slug,
            'is_active' => true,
        ]);

        CoordinatorScopeAssignment::query()->create([
            'company_id' => $company->id,
            'coordinator_id' => $coordinatorProfile->id,
            'scope_type' => CoordinatorScopeAssignment::SCOPE_TYPE_SITE,
            'site_id' => $siteNorth->id,
            'starts_at' => now()->subHour(),
            'assignment_status' => CoordinatorScopeAssignment::STATUS_VIGENTE,
        ]);

        $agentUser = User::query()->create([
            'name' => 'Agente '.$slug,
            'email' => 'agent.'.$slug.'@test.local',
            'username' => 'agent-'.$slug,
            'phone' => fake()->numerify('90062####'),
            'password' => 'password',
            'is_active' => true,
        ]);
        $agentUser->assignRole('agent');

        AgentProfile::query()->create([
            'user_id' => $agentUser->id,
            'company_id' => $company->id,
            'code' => 'AG-'.$slug,
            'is_active' => true,
        ]);

        AgentAssignment::query()->create([
            'agent_id' => $agentUser->id,
            'work_point_id' => $legacyNorth->id,
            'coordinator_id' => $coordinatorUser->id,
            'shift_id' => null,
            'assigned_from' => now()->subHour(),
            'assigned_until' => now()->addHour(),
            'is_active' => true,
            'notes' => 'Asignacion legacy vigente',
            'created_by_user_id' => null,
        ]);

        return compact(
            'company',
            'siteNorth',
            'siteSouth',
            'postNorth',
            'postSouth',
            'coordinatorUser',
            'coordinatorProfile',
            'agentUser'
        );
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
