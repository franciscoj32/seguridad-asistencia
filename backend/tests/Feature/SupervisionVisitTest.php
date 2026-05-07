<?php

namespace Tests\Feature;

use App\Filament\Resources\SupervisionVisits\SupervisionVisitResource;
use App\Models\Company;
use App\Models\CoordinatorProfile;
use App\Models\CoordinatorScopeAssignment;
use App\Models\Post;
use App\Models\Site;
use App\Models\SupervisionVisit;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SupervisionVisitTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_with_zone_scope_can_register_supervision_for_post_in_zone(): void
    {
        $fixture = $this->createFixture(CoordinatorScopeAssignment::SCOPE_TYPE_ZONE);

        $visit = SupervisionVisit::query()->create([
            'company_id' => $fixture['company']->id,
            'coordinator_id' => $fixture['coordinatorProfile']->id,
            'site_id' => $fixture['siteNorth']->id,
            'post_id' => $fixture['postNorth']->id,
            'visited_at' => now(),
            'result' => SupervisionVisit::RESULT_OK,
            'notes' => 'Ronda conforme',
            'evidence_count' => 1,
        ]);

        $this->assertNotNull($visit->coordinator_scope_assignment_id);
    }

    public function test_coordinator_with_site_scope_can_register_supervision_for_site_and_post(): void
    {
        $fixture = $this->createFixture(CoordinatorScopeAssignment::SCOPE_TYPE_SITE);

        $siteVisit = SupervisionVisit::query()->create([
            'company_id' => $fixture['company']->id,
            'coordinator_id' => $fixture['coordinatorProfile']->id,
            'site_id' => $fixture['siteNorth']->id,
            'visited_at' => now(),
            'result' => SupervisionVisit::RESULT_OBSERVED,
            'notes' => 'Revision general de sede',
            'evidence_count' => 0,
        ]);

        $postVisit = SupervisionVisit::query()->create([
            'company_id' => $fixture['company']->id,
            'coordinator_id' => $fixture['coordinatorProfile']->id,
            'site_id' => $fixture['siteNorth']->id,
            'post_id' => $fixture['postNorth']->id,
            'visited_at' => now(),
            'result' => SupervisionVisit::RESULT_OK,
            'notes' => 'Revision puntual',
            'evidence_count' => 2,
        ]);

        $this->assertNotNull($siteVisit->coordinator_scope_assignment_id);
        $this->assertNotNull($postVisit->coordinator_scope_assignment_id);
    }

    public function test_coordinator_with_post_scope_only_can_register_on_that_post(): void
    {
        $fixture = $this->createFixture(CoordinatorScopeAssignment::SCOPE_TYPE_POST);

        SupervisionVisit::query()->create([
            'company_id' => $fixture['company']->id,
            'coordinator_id' => $fixture['coordinatorProfile']->id,
            'site_id' => $fixture['siteNorth']->id,
            'post_id' => $fixture['postNorth']->id,
            'visited_at' => now(),
            'result' => SupervisionVisit::RESULT_OK,
            'notes' => 'Post permitido',
            'evidence_count' => 0,
        ]);

        try {
            SupervisionVisit::query()->create([
                'company_id' => $fixture['company']->id,
                'coordinator_id' => $fixture['coordinatorProfile']->id,
                'site_id' => $fixture['siteNorth']->id,
                'visited_at' => now(),
                'result' => SupervisionVisit::RESULT_OK,
                'notes' => 'Sede completa fuera de alcance',
                'evidence_count' => 0,
            ]);

            $this->fail('Se esperaba ValidationException al supervisar fuera del alcance por puesto.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('site_id', $exception->errors());
        }
    }

    public function test_coordinator_cannot_register_supervision_outside_coverage(): void
    {
        $fixture = $this->createFixture(CoordinatorScopeAssignment::SCOPE_TYPE_SITE);

        try {
            SupervisionVisit::query()->create([
                'company_id' => $fixture['company']->id,
                'coordinator_id' => $fixture['coordinatorProfile']->id,
                'site_id' => $fixture['siteSouth']->id,
                'post_id' => $fixture['postSouth']->id,
                'visited_at' => now(),
                'result' => SupervisionVisit::RESULT_CRITICAL,
                'notes' => 'Intento fuera de cobertura',
                'evidence_count' => 0,
            ]);

            $this->fail('Se esperaba ValidationException por supervision fuera de cobertura.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('post_id', $exception->errors());
        }
    }

    public function test_admin_empresa_sees_company_supervisions_and_super_admin_sees_all(): void
    {
        $this->seedRoles();

        $fixtureA = $this->createFixture(CoordinatorScopeAssignment::SCOPE_TYPE_ZONE, 'empresa-a', 'Empresa A');
        $fixtureB = $this->createFixture(CoordinatorScopeAssignment::SCOPE_TYPE_ZONE, 'empresa-b', 'Empresa B');

        SupervisionVisit::query()->create([
            'company_id' => $fixtureA['company']->id,
            'coordinator_id' => $fixtureA['coordinatorProfile']->id,
            'site_id' => $fixtureA['siteNorth']->id,
            'post_id' => $fixtureA['postNorth']->id,
            'visited_at' => now(),
            'result' => SupervisionVisit::RESULT_OK,
            'notes' => 'Visita A',
            'evidence_count' => 0,
        ]);

        SupervisionVisit::query()->create([
            'company_id' => $fixtureB['company']->id,
            'coordinator_id' => $fixtureB['coordinatorProfile']->id,
            'site_id' => $fixtureB['siteNorth']->id,
            'post_id' => $fixtureB['postNorth']->id,
            'visited_at' => now(),
            'result' => SupervisionVisit::RESULT_OK,
            'notes' => 'Visita B',
            'evidence_count' => 0,
        ]);

        $adminEmpresa = User::query()->create([
            'name' => 'Admin Empresa',
            'email' => 'admin.supervision@test.local',
            'username' => 'admin-supervision',
            'phone' => '900510001',
            'password' => 'password',
            'is_active' => true,
        ]);
        $adminEmpresa->assignRole('admin_empresa');
        CoordinatorProfile::query()->create([
            'user_id' => $adminEmpresa->id,
            'company_id' => $fixtureA['company']->id,
            'code' => 'ADM-SUP',
            'is_active' => true,
        ]);

        $this->actingAs($adminEmpresa);
        $this->assertSame(1, SupervisionVisitResource::getEloquentQuery()->count());

        $superAdmin = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'super.supervision@test.local',
            'username' => 'super-supervision',
            'phone' => '900510002',
            'password' => 'password',
            'is_active' => true,
        ]);
        $superAdmin->assignRole('super_admin');

        $this->actingAs($superAdmin);
        $this->assertSame(2, SupervisionVisitResource::getEloquentQuery()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function createFixture(string $scopeType, string $slug = 'empresa-demo', string $name = 'Empresa Demo'): array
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

        $postNorth = Post::query()->create([
            'company_id' => $company->id,
            'site_id' => $siteNorth->id,
            'zone_id' => $zoneNorth->id,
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
            'phone' => fake()->numerify('90051####'),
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
            'scope_type' => $scopeType,
            'zone_id' => $scopeType === CoordinatorScopeAssignment::SCOPE_TYPE_ZONE ? $zoneNorth->id : null,
            'site_id' => $scopeType === CoordinatorScopeAssignment::SCOPE_TYPE_SITE ? $siteNorth->id : null,
            'post_id' => $scopeType === CoordinatorScopeAssignment::SCOPE_TYPE_POST ? $postNorth->id : null,
            'starts_at' => now()->subHour(),
            'assignment_status' => CoordinatorScopeAssignment::STATUS_VIGENTE,
        ]);

        return compact(
            'company',
            'zoneNorth',
            'zoneSouth',
            'siteNorth',
            'siteSouth',
            'postNorth',
            'postSouth',
            'coordinatorUser',
            'coordinatorProfile',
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
