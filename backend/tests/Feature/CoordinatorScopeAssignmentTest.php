<?php

namespace Tests\Feature;

use App\Filament\Resources\CoordinatorScopes\CoordinatorScopeAssignmentResource;
use App\Models\Company;
use App\Models\CoordinatorProfile;
use App\Models\CoordinatorScopeAssignment;
use App\Models\Post;
use App\Models\Site;
use App\Models\User;
use App\Models\Zone;
use App\Services\CoordinatorScopeResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CoordinatorScopeAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_zone_scope_resolver_returns_posts_from_zone_only(): void
    {
        $structure = $this->createCompanyStructure();

        CoordinatorScopeAssignment::query()->create([
            'company_id' => $structure['company']->id,
            'coordinator_id' => $structure['coordinatorProfile']->id,
            'scope_type' => CoordinatorScopeAssignment::SCOPE_TYPE_ZONE,
            'zone_id' => $structure['zoneNorth']->id,
            'starts_at' => now()->subHour(),
            'assignment_status' => CoordinatorScopeAssignment::STATUS_VIGENTE,
        ]);

        $resolver = app(CoordinatorScopeResolver::class);
        $postIds = $resolver->postIdsFor($structure['coordinatorProfile']);

        $this->assertCount(2, $postIds);
        $this->assertTrue($postIds->contains($structure['postNorthGate']->id));
        $this->assertTrue($postIds->contains($structure['postNorthTower']->id));
        $this->assertFalse($postIds->contains($structure['postSouthGate']->id));
        $this->assertTrue($resolver->canOperateOnPost($structure['coordinatorProfile'], $structure['postNorthGate']));
        $this->assertFalse($resolver->canOperateOnPost($structure['coordinatorProfile'], $structure['postSouthGate']));
    }

    public function test_site_scope_resolver_returns_posts_from_site_only(): void
    {
        $structure = $this->createCompanyStructure();

        CoordinatorScopeAssignment::query()->create([
            'company_id' => $structure['company']->id,
            'coordinator_id' => $structure['coordinatorProfile']->id,
            'scope_type' => CoordinatorScopeAssignment::SCOPE_TYPE_SITE,
            'site_id' => $structure['siteSouth']->id,
            'starts_at' => now()->subHour(),
            'assignment_status' => CoordinatorScopeAssignment::STATUS_VIGENTE,
        ]);

        $resolver = app(CoordinatorScopeResolver::class);
        $postIds = $resolver->postIdsFor($structure['coordinatorProfile']);

        $this->assertCount(1, $postIds);
        $this->assertTrue($postIds->contains($structure['postSouthGate']->id));
        $this->assertFalse($postIds->contains($structure['postNorthGate']->id));
        $this->assertFalse($resolver->canOperateOnPost($structure['coordinatorProfile'], $structure['postNorthGate']));
    }

    public function test_post_scope_resolver_returns_only_direct_post(): void
    {
        $structure = $this->createCompanyStructure();

        CoordinatorScopeAssignment::query()->create([
            'company_id' => $structure['company']->id,
            'coordinator_id' => $structure['coordinatorProfile']->id,
            'scope_type' => CoordinatorScopeAssignment::SCOPE_TYPE_POST,
            'post_id' => $structure['postNorthTower']->id,
            'starts_at' => now()->subHour(),
            'assignment_status' => CoordinatorScopeAssignment::STATUS_VIGENTE,
        ]);

        $resolver = app(CoordinatorScopeResolver::class);
        $postIds = $resolver->postIdsFor($structure['coordinatorProfile']);

        $this->assertCount(1, $postIds);
        $this->assertTrue($postIds->contains($structure['postNorthTower']->id));
        $this->assertFalse($postIds->contains($structure['postNorthGate']->id));
        $this->assertFalse($postIds->contains($structure['postSouthGate']->id));
    }

    public function test_scope_assignment_validation_rejects_cross_company_and_conflicting_overlap(): void
    {
        $structure = $this->createCompanyStructure();

        $otherCompany = Company::query()->create([
            'name' => 'Empresa B',
            'slug' => 'empresa-b',
            'is_active' => true,
        ]);

        $otherZone = Zone::query()->create([
            'company_id' => $otherCompany->id,
            'code' => 'ZB',
            'name' => 'Zona Externa',
            'is_active' => true,
        ]);

        try {
            CoordinatorScopeAssignment::query()->create([
                'company_id' => $structure['company']->id,
                'coordinator_id' => $structure['coordinatorProfile']->id,
                'scope_type' => CoordinatorScopeAssignment::SCOPE_TYPE_ZONE,
                'zone_id' => $otherZone->id,
                'starts_at' => now()->subHour(),
                'assignment_status' => CoordinatorScopeAssignment::STATUS_VIGENTE,
            ]);

            $this->fail('Se esperaba ValidationException por empresa cruzada.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('zone_id', $exception->errors());
        }

        CoordinatorScopeAssignment::query()->create([
            'company_id' => $structure['company']->id,
            'coordinator_id' => $structure['coordinatorProfile']->id,
            'scope_type' => CoordinatorScopeAssignment::SCOPE_TYPE_ZONE,
            'zone_id' => $structure['zoneNorth']->id,
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->addHour(),
            'assignment_status' => CoordinatorScopeAssignment::STATUS_VIGENTE,
        ]);

        try {
            CoordinatorScopeAssignment::query()->create([
                'company_id' => $structure['company']->id,
                'coordinator_id' => $structure['coordinatorProfile']->id,
                'scope_type' => CoordinatorScopeAssignment::SCOPE_TYPE_ZONE,
                'zone_id' => $structure['zoneNorth']->id,
                'starts_at' => now(),
                'ends_at' => now()->addHours(2),
                'assignment_status' => CoordinatorScopeAssignment::STATUS_VIGENTE,
            ]);

            $this->fail('Se esperaba ValidationException por solapamiento conflictivo.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('starts_at', $exception->errors());
        }
    }

    public function test_admin_empresa_manages_only_own_company_scopes_and_super_admin_sees_all(): void
    {
        $this->seedRoles();

        $companyA = Company::query()->create([
            'name' => 'Empresa A',
            'slug' => 'empresa-a',
            'is_active' => true,
        ]);
        $companyB = Company::query()->create([
            'name' => 'Empresa B',
            'slug' => 'empresa-b',
            'is_active' => true,
        ]);

        $coordA = $this->createCoordinatorProfile($companyA, 'coord.a@test.local', 'coord-a', 'CO-A');
        $coordB = $this->createCoordinatorProfile($companyB, 'coord.b@test.local', 'coord-b', 'CO-B');

        $zoneA = Zone::query()->create([
            'company_id' => $companyA->id,
            'code' => 'ZA',
            'name' => 'Zona A',
            'is_active' => true,
        ]);
        $zoneB = Zone::query()->create([
            'company_id' => $companyB->id,
            'code' => 'ZB',
            'name' => 'Zona B',
            'is_active' => true,
        ]);

        CoordinatorScopeAssignment::query()->create([
            'company_id' => $companyA->id,
            'coordinator_id' => $coordA->id,
            'scope_type' => CoordinatorScopeAssignment::SCOPE_TYPE_ZONE,
            'zone_id' => $zoneA->id,
            'starts_at' => now()->subHour(),
            'assignment_status' => CoordinatorScopeAssignment::STATUS_VIGENTE,
        ]);
        CoordinatorScopeAssignment::query()->create([
            'company_id' => $companyB->id,
            'coordinator_id' => $coordB->id,
            'scope_type' => CoordinatorScopeAssignment::SCOPE_TYPE_ZONE,
            'zone_id' => $zoneB->id,
            'starts_at' => now()->subHour(),
            'assignment_status' => CoordinatorScopeAssignment::STATUS_VIGENTE,
        ]);

        $adminEmpresa = User::query()->create([
            'name' => 'Admin Empresa',
            'email' => 'admin.empresa.scope@test.local',
            'username' => 'admin-empresa-scope',
            'phone' => '900300001',
            'password' => 'password',
            'is_active' => true,
        ]);
        $adminEmpresa->assignRole('admin_empresa');
        CoordinatorProfile::query()->create([
            'user_id' => $adminEmpresa->id,
            'company_id' => $companyA->id,
            'code' => 'ADM-A',
            'is_active' => true,
        ]);

        $this->actingAs($adminEmpresa);
        $this->assertTrue(CoordinatorScopeAssignmentResource::canCreate());
        $this->assertSame(1, CoordinatorScopeAssignmentResource::getEloquentQuery()->count());

        $superAdmin = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'super.scope@test.local',
            'username' => 'super-scope',
            'phone' => '900300002',
            'password' => 'password',
            'is_active' => true,
        ]);
        $superAdmin->assignRole('super_admin');

        $this->actingAs($superAdmin);
        $this->assertSame(2, CoordinatorScopeAssignmentResource::getEloquentQuery()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function createCompanyStructure(): array
    {
        $this->seedRoles();

        $company = Company::query()->create([
            'name' => 'Empresa Demo',
            'slug' => 'empresa-demo',
            'is_active' => true,
        ]);

        $coordinatorProfile = $this->createCoordinatorProfile($company, 'coord.scope@test.local', 'coord-scope', 'CO-SCOPE');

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

        $postNorthGate = Post::query()->create([
            'company_id' => $company->id,
            'site_id' => $siteNorth->id,
            'zone_id' => $zoneNorth->id,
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
            'code' => 'POST-S1',
            'name' => 'Acceso Sur',
            'type' => 'gate',
            'latitude' => -12.2000000,
            'longitude' => -77.1000000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);

        return compact(
            'company',
            'coordinatorProfile',
            'zoneNorth',
            'zoneSouth',
            'siteNorth',
            'siteSouth',
            'postNorthGate',
            'postNorthTower',
            'postSouthGate',
        );
    }

    private function createCoordinatorProfile(Company $company, string $email, string $username, string $code): CoordinatorProfile
    {
        $user = User::query()->create([
            'name' => 'Coordinador '.strtoupper($code),
            'email' => $email,
            'username' => $username,
            'phone' => fake()->numerify('9003#####'),
            'password' => 'password',
            'is_active' => true,
        ]);
        $user->assignRole('coordinator');

        return CoordinatorProfile::query()->create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'code' => $code,
            'is_active' => true,
        ]);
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
