<?php

namespace Tests\Feature;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\ServiceContracts\ServiceContractResource;
use App\Filament\Resources\Sites\SiteResource;
use App\Filament\Resources\WorkPoints\WorkPointResource;
use App\Filament\Resources\Zones\ZoneResource;
use App\Models\Company;
use App\Models\CoordinatorProfile;
use App\Models\Post;
use App\Models\ServiceContract;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkPoint;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FilamentCompanyAwareResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_empresa_only_sees_own_records_in_filament_resources(): void
    {
        [$companyA, $companyB] = $this->createCompaniesWithStructure();
        $user = $this->createScopedAdminUser($companyA);

        $this->actingAs($user);

        $this->assertSame(1, CompanyResource::getEloquentQuery()->count());
        $this->assertSame($companyA->id, CompanyResource::getEloquentQuery()->firstOrFail()->id);
        $this->assertSame(1, SiteResource::getEloquentQuery()->count());
        $this->assertSame(1, PostResource::getEloquentQuery()->count());
        $this->assertSame(1, ZoneResource::getEloquentQuery()->count());
        $this->assertSame(1, ServiceContractResource::getEloquentQuery()->count());
        $this->assertSame(1, WorkPointResource::getEloquentQuery()->count());
        $this->assertNotSame($companyB->id, WorkPointResource::getEloquentQuery()->firstOrFail()->company_id);
    }

    public function test_super_admin_sees_all_records_in_filament_resources(): void
    {
        $this->createCompaniesWithStructure();
        $user = $this->createGlobalUser();

        $this->actingAs($user);

        $this->assertSame(2, CompanyResource::getEloquentQuery()->count());
        $this->assertSame(2, SiteResource::getEloquentQuery()->count());
        $this->assertSame(2, PostResource::getEloquentQuery()->count());
        $this->assertSame(2, ZoneResource::getEloquentQuery()->count());
        $this->assertSame(2, ServiceContractResource::getEloquentQuery()->count());
        $this->assertSame(2, WorkPointResource::getEloquentQuery()->count());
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

        WorkPoint::query()->create([
            'company_id' => $companyA->id,
            'name' => 'Legacy A',
            'type' => 'building',
            'address' => 'Direccion A',
            'latitude' => -12.1000000,
            'longitude' => -77.0000000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);

        WorkPoint::query()->create([
            'company_id' => $companyB->id,
            'name' => 'Legacy B',
            'type' => 'building',
            'address' => 'Direccion B',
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
            'email' => 'admin-empresa-filament@test.local',
            'username' => 'admin.empresa.filament',
            'phone' => '900001211',
            'password' => 'password',
            'is_active' => true,
        ]);

        $user->assignRole('admin_empresa');

        CoordinatorProfile::query()->create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'code' => 'COORD-ADMIN-FILAMENT',
            'is_active' => true,
        ]);

        return $user;
    }

    private function createGlobalUser(): User
    {
        $user = User::query()->create([
            'name' => 'Super Admin Filament',
            'email' => 'super-admin-filament@test.local',
            'username' => 'super.admin.filament',
            'phone' => '900001212',
            'password' => 'password',
            'is_active' => true,
        ]);

        $user->assignRole('super_admin');

        return $user;
    }
}
