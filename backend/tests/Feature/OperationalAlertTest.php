<?php

namespace Tests\Feature;

use App\Filament\Resources\OperationalAlerts\OperationalAlertResource;
use App\Models\AgentAssignment;
use App\Models\Company;
use App\Models\CoordinatorProfile;
use App\Models\CoordinatorScopeAssignment;
use App\Models\Incident;
use App\Models\OperationalAlert;
use App\Models\Post;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkPoint;
use App\Models\Zone;
use App\Services\OperationalAlertGenerator;
use App\Services\OperationalAlertManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OperationalAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_critical_incident_generates_alert(): void
    {
        $fixture = $this->createFixture();

        $incident = Incident::query()->create([
            'company_id' => $fixture['company']->id,
            'reporter_user_id' => $fixture['coordinatorUser']->id,
            'site_id' => $fixture['siteNorth']->id,
            'post_id' => $fixture['postNorth']->id,
            'type' => 'seguridad',
            'severity' => Incident::SEVERITY_CRITICAL,
            'occurred_at' => now(),
            'description' => 'Incidente critico de prueba',
            'status' => Incident::STATUS_OPEN,
        ]);

        $alert = OperationalAlert::query()->where('source_type', Incident::class)->where('source_id', $incident->id)->first();

        $this->assertNotNull($alert);
        $this->assertSame('incidente_critico', $alert->type);
        $this->assertSame(OperationalAlert::SEVERITY_CRITICAL, $alert->severity);
    }

    public function test_coordinator_only_sees_alerts_within_coverage(): void
    {
        $fixture = $this->createFixture();

        OperationalAlert::query()->create([
            'company_id' => $fixture['company']->id,
            'type' => 'otro',
            'severity' => OperationalAlert::SEVERITY_WARNING,
            'status' => OperationalAlert::STATUS_OPEN,
            'title' => 'Alerta dentro',
            'message' => 'Visible',
            'source_type' => Post::class,
            'source_id' => $fixture['postNorth']->id,
            'site_id' => $fixture['siteNorth']->id,
            'post_id' => $fixture['postNorth']->id,
            'coordinator_id' => $fixture['coordinatorProfile']->id,
            'triggered_at' => now(),
        ]);
        OperationalAlert::query()->create([
            'company_id' => $fixture['company']->id,
            'type' => 'otro',
            'severity' => OperationalAlert::SEVERITY_WARNING,
            'status' => OperationalAlert::STATUS_OPEN,
            'title' => 'Alerta fuera',
            'message' => 'No visible',
            'source_type' => Post::class,
            'source_id' => $fixture['postSouth']->id,
            'site_id' => $fixture['siteSouth']->id,
            'post_id' => $fixture['postSouth']->id,
            'coordinator_id' => $fixture['coordinatorProfile']->id,
            'triggered_at' => now(),
        ]);

        $this->actingAs($fixture['coordinatorUser']);

        $this->assertSame(1, OperationalAlertResource::getEloquentQuery()->count());
        $this->assertSame('Alerta dentro', OperationalAlertResource::getEloquentQuery()->firstOrFail()->title);
    }

    public function test_admin_empresa_only_sees_alerts_of_own_company(): void
    {
        $this->seedRoles();

        $fixtureA = $this->createFixture('empresa-a', 'Empresa A');
        $fixtureB = $this->createFixture('empresa-b', 'Empresa B');

        OperationalAlert::query()->create([
            'company_id' => $fixtureA['company']->id,
            'type' => 'otro',
            'severity' => OperationalAlert::SEVERITY_INFO,
            'status' => OperationalAlert::STATUS_OPEN,
            'title' => 'Empresa A',
            'message' => 'A',
            'source_type' => Post::class,
            'source_id' => $fixtureA['postNorth']->id,
            'site_id' => $fixtureA['siteNorth']->id,
            'post_id' => $fixtureA['postNorth']->id,
            'triggered_at' => now(),
        ]);
        OperationalAlert::query()->create([
            'company_id' => $fixtureB['company']->id,
            'type' => 'otro',
            'severity' => OperationalAlert::SEVERITY_INFO,
            'status' => OperationalAlert::STATUS_OPEN,
            'title' => 'Empresa B',
            'message' => 'B',
            'source_type' => Post::class,
            'source_id' => $fixtureB['postNorth']->id,
            'site_id' => $fixtureB['siteNorth']->id,
            'post_id' => $fixtureB['postNorth']->id,
            'triggered_at' => now(),
        ]);

        $adminEmpresa = User::query()->create([
            'name' => 'Admin Empresa',
            'email' => 'admin.alert@test.local',
            'username' => 'admin-alert',
            'phone' => '900710001',
            'password' => 'password',
            'is_active' => true,
        ]);
        $adminEmpresa->assignRole('admin_empresa');
        CoordinatorProfile::query()->create([
            'user_id' => $adminEmpresa->id,
            'company_id' => $fixtureA['company']->id,
            'code' => 'ADM-ALERT',
            'is_active' => true,
        ]);

        $this->actingAs($adminEmpresa);
        $this->assertSame(1, OperationalAlertResource::getEloquentQuery()->count());
    }

    public function test_alert_can_be_acknowledged_and_resolved(): void
    {
        $this->seedRoles();

        $company = Company::query()->create([
            'name' => 'Empresa Demo',
            'slug' => 'empresa-demo',
            'is_active' => true,
        ]);

        $user = User::query()->create([
            'name' => 'Operador',
            'email' => 'operator@test.local',
            'username' => 'operator',
            'phone' => '900710002',
            'password' => 'password',
            'is_active' => true,
        ]);
        $user->assignRole('admin');

        $alert = OperationalAlert::query()->create([
            'company_id' => $company->id,
            'type' => 'otro',
            'severity' => OperationalAlert::SEVERITY_WARNING,
            'status' => OperationalAlert::STATUS_OPEN,
            'title' => 'Alerta',
            'message' => 'Alerta de prueba',
            'source_type' => Company::class,
            'source_id' => $company->id,
            'triggered_at' => now(),
        ]);

        $manager = app(OperationalAlertManager::class);
        $manager->acknowledge($alert, $user);
        $alert->refresh();

        $this->assertSame(OperationalAlert::STATUS_ACKNOWLEDGED, $alert->status);
        $this->assertNotNull($alert->acknowledged_at);
        $this->assertSame($user->id, $alert->acknowledged_by_user_id);

        $manager->resolve($alert, $user);
        $alert->refresh();

        $this->assertSame(OperationalAlert::STATUS_RESOLVED, $alert->status);
        $this->assertNotNull($alert->resolved_at);
        $this->assertSame($user->id, $alert->resolved_by_user_id);
    }

    public function test_no_duplicate_alerts_are_generated_for_same_source(): void
    {
        $fixture = $this->createFixture();

        $incident = Incident::query()->create([
            'company_id' => $fixture['company']->id,
            'reporter_user_id' => $fixture['coordinatorUser']->id,
            'site_id' => $fixture['siteNorth']->id,
            'post_id' => $fixture['postNorth']->id,
            'type' => 'seguridad',
            'severity' => Incident::SEVERITY_CRITICAL,
            'occurred_at' => now(),
            'description' => 'Incidente critico duplicable',
            'status' => Incident::STATUS_OPEN,
        ]);

        $incident->update([
            'description' => 'Incidente critico duplicable actualizado',
        ]);

        $this->assertSame(1, OperationalAlert::query()
            ->where('source_type', Incident::class)
            ->where('source_id', $incident->id)
            ->count());
    }

    public function test_uncovered_post_alert_generation_is_deduplicated(): void
    {
        $fixture = $this->createFixture();

        AgentAssignment::query()->where('work_point_id', $fixture['legacyNorth']->id)->delete();

        $generator = app(OperationalAlertGenerator::class);
        $generator->generateUncoveredPostAlerts();
        $generator->generateUncoveredPostAlerts();

        $this->assertSame(1, OperationalAlert::query()
            ->where('type', 'puesto_sin_cobertura')
            ->where('source_type', Post::class)
            ->where('source_id', $fixture['postNorth']->id)
            ->count());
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
            'phone' => fake()->numerify('90072####'),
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
            'phone' => fake()->numerify('90073####'),
            'password' => 'password',
            'is_active' => true,
        ]);
        $agentUser->assignRole('agent');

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
            'legacyNorth',
            'legacySouth'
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
