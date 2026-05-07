<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Post;
use App\Models\Site;
use App\Models\WorkPoint;
use Illuminate\Support\Facades\DB;

class LegacyWorkPointBackfillService
{
    public function run(bool $dryRun = false): array
    {
        $stats = [
            'companies_processed' => 0,
            'sites_created' => 0,
            'posts_created' => 0,
            'posts_existing' => 0,
            'incidents' => 0,
        ];

        $callback = function () use (&$stats): void {
            Company::query()
                ->with(['workPoints', 'sites'])
                ->orderBy('id')
                ->chunkById(100, function ($companies) use (&$stats): void {
                    foreach ($companies as $company) {
                        $stats['companies_processed']++;
                        $site = $this->ensureLegacyPlaceholderSite($company, $stats);

                        foreach ($company->workPoints as $workPoint) {
                            if (Post::query()->where('legacy_work_point_id', $workPoint->id)->exists()) {
                                $stats['posts_existing']++;
                                continue;
                            }

                            Post::create([
                                'company_id' => $company->id,
                                'site_id' => $site->id,
                                'legacy_work_point_id' => $workPoint->id,
                                'code' => sprintf('LEGACY-WP-%d', $workPoint->id),
                                'name' => $workPoint->name,
                                'type' => $workPoint->type,
                                'address' => $workPoint->address,
                                'latitude' => $workPoint->latitude,
                                'longitude' => $workPoint->longitude,
                                'allowed_radius_meters' => $workPoint->allowed_radius_meters,
                                'is_active' => $workPoint->is_active,
                            ]);

                            $stats['posts_created']++;
                        }
                    }
                });
        };

        if ($dryRun) {
            try {
                DB::transaction(function () use ($callback): void {
                    $callback();
                    throw new DryRunCompletedException;
                });
            } catch (DryRunCompletedException) {
                return $stats;
            }

            return $stats;
        }

        $callback();

        return $stats;
    }

    public function report(): array
    {
        $mappedLegacyIds = Post::query()
            ->whereNotNull('legacy_work_point_id')
            ->pluck('legacy_work_point_id');

        return [
            'work_points_total' => WorkPoint::query()->count(),
            'posts_mapped_total' => Post::query()->whereNotNull('legacy_work_point_id')->count(),
            'work_points_without_post' => WorkPoint::query()->whereNotIn('id', $mappedLegacyIds)->count(),
            'duplicate_legacy_mappings' => Post::query()
                ->whereNotNull('legacy_work_point_id')
                ->select('legacy_work_point_id')
                ->groupBy('legacy_work_point_id')
                ->havingRaw('COUNT(*) > 1')
                ->count(),
        ];
    }

    private function ensureLegacyPlaceholderSite(Company $company, array &$stats): Site
    {
        $site = Site::query()->firstOrCreate(
            [
                'company_id' => $company->id,
                'code' => sprintf('BASE-%d', $company->id),
            ],
            [
                'name' => 'Base operativa inicial',
                'type' => 'legacy_placeholder',
                'origin' => 'legacy_placeholder',
                'address' => $company->address,
                'contact_name' => $company->contact_name,
                'contact_phone' => $company->contact_phone,
                'is_active' => true,
            ],
        );

        if ($site->wasRecentlyCreated) {
            $stats['sites_created']++;
        }

        return $site;
    }
}

class DryRunCompletedException extends \RuntimeException {}
