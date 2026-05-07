<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CoordinatorProfile;
use App\Models\Post;
use App\Models\ServiceContract;
use App\Models\Site;
use App\Models\User;
use App\Models\Zone;
use App\Services\CurrentCompanyContextResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompanyAwareScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_empresa_only_sees_own_company_sites_and_posts(): void
    {
        [$companyA, $companyB] = $this->createCompaniesWithStructure();
        $user = $this->createScopedAdminUser($companyA);

        Sanctum::actingAs($user);

        $this->getJson('/api/v3/sites')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.company_id', $companyA->id);

        $this->getJson('/api/v3/posts')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.company_id', $companyA->id);

        $this->getJson('/api/v3/sites?company_id='.$companyB->id)
            ->assertForbidden();

        $this->getJson('/api/v3/posts?company_id='.$companyB->id)
            ->assertForbidden();
    }

    public function test_super_admin_can_see_everything_and_filter_by_company(): void
    {
        [$companyA, $companyB] = $this->createCompaniesWithStructure();
        $user = $this->createGlobalUser();

        Sanctum::actingAs($user);

        $this->getJson('/api/v3/sites')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/v3/posts')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/v3/posts?company_id='.$companyB->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.company_id', $companyB->id);
    }

    public function test_company_aware_scope_filters_main_queries(): void
    {
        [$companyA, $companyB] = $this->createCompaniesWithStructure();
        $user = $this->createScopedAdminUser($companyA);

        $context = app(CurrentCompanyContextResolver::class)->resolveFor($user);

        $this->assertSame(1, Site::query()->withinCompanyContext($context)->count());
        $this->assertSame(1, Post::query()->withinCompanyContext($context)->count());
        $this->assertSame(1, Zone::query()->withinCompanyContext($context)->count());
        $this->assertSame(1, ServiceContract::query()->withinCompanyContext($context)->count());
        $this->assertNotSame($companyB->id, Site::query()->withinCompanyContext($context)->first()?->company_id);
    }

    /**
     * @return array{0: Company, 1: Company}
     */
    private function createCompaniesWithStructure(): array
    {
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Role::query()->firstOrCreate(['name' => 'admin_empresa', 'guard_name' => 'web']);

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

        $siteA = Site::query()->create([
            'company_id' => $companyA->id,
            'zone_id' => $zoneA->id,
            'code' => 'SITE-A',
            'name' => 'Sede A',
            'type' => 'base',
            'origin' => 'real',
            'is_active' => true,
        ]);

        $siteB = Site::query()->create([
            'company_id' => $companyB->id,
            'zone_id' => $zoneB->id,
            'code' => 'SITE-B',
            'name' => 'Sede B',
            'type' => 'base',
            'origin' => 'real',
            'is_active' => true,
        ]);

        $contractA = ServiceContract::query()->create([
            'company_id' => $companyA->id,
            'site_id' => $siteA->id,
            'name' => 'Contrato A',
            'starts_at' => now(),
            'status' => 'active',
        ]);

        $contractB = ServiceContract::query()->create([
            'company_id' => $companyB->id,
            'site_id' => $siteB->id,
            'name' => 'Contrato B',
            'starts_at' => now(),
            'status' => 'active',
        ]);

        Post::query()->create([
            'company_id' => $companyA->id,
            'site_id' => $siteA->id,
            'zone_id' => $zoneA->id,
            'service_contract_id' => $contractA->id,
            'code' => 'POST-A',
            'name' => 'Puesto A',
            'type' => 'gate',
            'latitude' => -12.1000000,
            'longitude' => -77.0000000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);

        Post::query()->create([
            'company_id' => $companyB->id,
            'site_id' => $siteB->id,
            'zone_id' => $zoneB->id,
            'service_contract_id' => $contractB->id,
            'code' => 'POST-B',
            'name' => 'Puesto B',
            'type' => 'gate',
            'latitude' => -12.2000000,
            'longitude' => -77.1000000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);

        return [$companyA, $companyB];
    }

    private function createScopedAdminUser(Company $company): User
    {
        $user = User::query()->create([
            'name' => 'Admin Empresa',
            'email' => 'admin-empresa@test.local',
            'username' => 'admin.empresa',
            'phone' => '900001111',
            'password' => 'password',
            'is_active' => true,
        ]);

        $user->assignRole('admin_empresa');

        CoordinatorProfile::query()->create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'code' => 'COORD-ADMIN',
            'is_active' => true,
        ]);

        return $user;
    }

    private function createGlobalUser(): User
    {
        $user = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'super-admin@test.local',
            'username' => 'super.admin',
            'phone' => '900001112',
            'password' => 'password',
            'is_active' => true,
        ]);

        $user->assignRole('super_admin');

        return $user;
    }
}
