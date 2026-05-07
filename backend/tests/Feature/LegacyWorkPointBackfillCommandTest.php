<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Post;
use App\Models\Site;
use App\Models\WorkPoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyWorkPointBackfillCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_backfills_posts_from_legacy_work_points(): void
    {
        $company = Company::query()->create([
            'name' => 'Empresa Prueba',
            'is_active' => true,
        ]);

        $workPoint = WorkPoint::query()->create([
            'company_id' => $company->id,
            'name' => 'Acceso Norte',
            'type' => 'building',
            'address' => 'Av. Demo 123',
            'latitude' => -12.1000000,
            'longitude' => -77.0000000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);

        $this->artisan('app:backfill-legacy-work-points')
            ->assertSuccessful();

        $site = Site::query()->where('company_id', $company->id)->first();

        $this->assertNotNull($site);
        $this->assertSame('legacy_placeholder', $site->origin);

        $post = Post::query()->where('legacy_work_point_id', $workPoint->id)->first();

        $this->assertNotNull($post);
        $this->assertSame($site->id, $post->site_id);
        $this->assertSame('LEGACY-WP-'.$workPoint->id, $post->code);
        $this->assertSame('Acceso Norte', $post->name);
    }

    public function test_it_is_idempotent_when_backfill_runs_multiple_times(): void
    {
        $company = Company::query()->create([
            'name' => 'Empresa Prueba',
            'is_active' => true,
        ]);

        WorkPoint::query()->create([
            'company_id' => $company->id,
            'name' => 'Acceso Norte',
            'type' => 'building',
            'address' => 'Av. Demo 123',
            'latitude' => -12.1000000,
            'longitude' => -77.0000000,
            'allowed_radius_meters' => 50,
            'is_active' => true,
        ]);

        $this->artisan('app:backfill-legacy-work-points')->assertSuccessful();
        $this->artisan('app:backfill-legacy-work-points')->assertSuccessful();

        $this->assertSame(1, Site::query()->count());
        $this->assertSame(1, Post::query()->count());
    }
}
