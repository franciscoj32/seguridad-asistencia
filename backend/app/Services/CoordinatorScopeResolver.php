<?php

namespace App\Services;

use App\Models\CoordinatorProfile;
use App\Models\CoordinatorScopeAssignment;
use App\Models\AgentAssignment;
use App\Models\Post;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkPoint;
use App\Models\Zone;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class CoordinatorScopeResolver
{
    public function assignmentsFor(CoordinatorProfile|User|int $coordinator, CarbonInterface|string|null $at = null): Collection
    {
        $profile = $this->resolveCoordinatorProfile($coordinator);

        return CoordinatorScopeAssignment::query()
            ->with(['zone', 'site.zone', 'post.site', 'post.zone'])
            ->forCoordinator($profile)
            ->activeAt($at)
            ->orderBy('priority')
            ->orderBy('starts_at')
            ->get();
    }

    public function zoneIdsFor(CoordinatorProfile|User|int $coordinator, CarbonInterface|string|null $at = null): Collection
    {
        $assignments = $this->assignmentsFor($coordinator, $at);
        $zoneIds = collect();

        $zoneIds = $zoneIds->merge(
            $assignments->where('scope_type', CoordinatorScopeAssignment::SCOPE_TYPE_ZONE)->pluck('zone_id')
        );

        return $zoneIds
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    public function siteIdsFor(CoordinatorProfile|User|int $coordinator, CarbonInterface|string|null $at = null): Collection
    {
        $profile = $this->resolveCoordinatorProfile($coordinator);
        $assignments = $this->assignmentsFor($profile, $at);

        $directSiteIds = $assignments
            ->where('scope_type', CoordinatorScopeAssignment::SCOPE_TYPE_SITE)
            ->pluck('site_id')
            ->filter()
            ->map(fn ($id) => (int) $id);

        $zoneIds = $this->zoneIdsFor($profile, $at);
        $zoneSiteIds = $zoneIds->isEmpty()
            ? collect()
            : Site::query()
                ->forCompany($profile->company_id)
                ->whereIn('zone_id', $zoneIds->all())
                ->pluck('id');

        return $directSiteIds
            ->merge($zoneSiteIds)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    public function postIdsFor(CoordinatorProfile|User|int $coordinator, CarbonInterface|string|null $at = null): Collection
    {
        $profile = $this->resolveCoordinatorProfile($coordinator);
        $assignments = $this->assignmentsFor($profile, $at);
        $zoneIds = $assignments
            ->where('scope_type', CoordinatorScopeAssignment::SCOPE_TYPE_ZONE)
            ->pluck('zone_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        $siteIds = $assignments
            ->where('scope_type', CoordinatorScopeAssignment::SCOPE_TYPE_SITE)
            ->pluck('site_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $directPostIds = $assignments
            ->where('scope_type', CoordinatorScopeAssignment::SCOPE_TYPE_POST)
            ->pluck('post_id')
            ->filter()
            ->map(fn ($id) => (int) $id);

        if ($zoneIds->isEmpty() && $siteIds->isEmpty() && $directPostIds->isEmpty()) {
            return collect();
        }

        $coveredPosts = Post::query()
            ->forCompany($profile->company_id)
            ->where(function (Builder $query) use ($zoneIds, $siteIds, $directPostIds): void {
                if ($zoneIds->isNotEmpty()) {
                    $query->whereIn('zone_id', $zoneIds->all());
                }

                if ($siteIds->isNotEmpty()) {
                    $query->orWhereIn('site_id', $siteIds->all());
                }

                if ($directPostIds->isNotEmpty()) {
                    $query->orWhereIn('id', $directPostIds->all());
                }
            })
            ->pluck('id');

        return $coveredPosts
            ->merge($directPostIds)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    public function zonesFor(CoordinatorProfile|User|int $coordinator, CarbonInterface|string|null $at = null): Collection
    {
        $profile = $this->resolveCoordinatorProfile($coordinator);

        return Zone::query()
            ->forCompany($profile->company_id)
            ->whereIn('id', $this->zoneIdsFor($profile, $at)->all())
            ->orderBy('name')
            ->get();
    }

    public function sitesFor(CoordinatorProfile|User|int $coordinator, CarbonInterface|string|null $at = null): Collection
    {
        $profile = $this->resolveCoordinatorProfile($coordinator);

        return Site::query()
            ->forCompany($profile->company_id)
            ->whereIn('id', $this->siteIdsFor($profile, $at)->all())
            ->orderBy('name')
            ->get();
    }

    public function canOperateOnSite(CoordinatorProfile|User|int $coordinator, Site|int $site, CarbonInterface|string|null $at = null): bool
    {
        $siteId = $site instanceof Site ? $site->id : $site;

        return $this->siteIdsFor($coordinator, $at)->contains((int) $siteId);
    }

    public function postsFor(CoordinatorProfile|User|int $coordinator, CarbonInterface|string|null $at = null): Collection
    {
        $profile = $this->resolveCoordinatorProfile($coordinator);

        return Post::query()
            ->forCompany($profile->company_id)
            ->whereIn('id', $this->postIdsFor($profile, $at)->all())
            ->orderBy('name')
            ->get();
    }

    public function legacyWorkPointIdsFor(CoordinatorProfile|User|int $coordinator, CarbonInterface|string|null $at = null): Collection
    {
        return $this->postsFor($coordinator, $at)
            ->pluck('legacy_work_point_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    public function legacyWorkPointsFor(CoordinatorProfile|User|int $coordinator, CarbonInterface|string|null $at = null): Collection
    {
        $profile = $this->resolveCoordinatorProfile($coordinator);
        $ids = $this->legacyWorkPointIdsFor($profile, $at);

        if ($ids->isEmpty()) {
            return collect();
        }

        return WorkPoint::query()
            ->where('company_id', $profile->company_id)
            ->whereIn('id', $ids->all())
            ->orderBy('name')
            ->get();
    }

    public function visibleAgentUserIdsFor(CoordinatorProfile|User|int $coordinator, CarbonInterface|string|null $at = null): Collection
    {
        $profile = $this->resolveCoordinatorProfile($coordinator);
        $at = $at instanceof CarbonInterface ? $at : ($at ? \Illuminate\Support\Carbon::parse($at) : now());
        $workPointIds = $this->legacyWorkPointIdsFor($profile, $at);

        if ($workPointIds->isEmpty()) {
            return collect();
        }

        return AgentAssignment::query()
            ->whereIn('work_point_id', $workPointIds->all())
            ->where('is_active', true)
            ->where('assigned_from', '<=', $at)
            ->where(function (Builder $query) use ($at): void {
                $query->whereNull('assigned_until')
                    ->orWhere('assigned_until', '>=', $at);
            })
            ->distinct()
            ->pluck('agent_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    public function canOperateOnPost(CoordinatorProfile|User|int $coordinator, Post|int $post, CarbonInterface|string|null $at = null): bool
    {
        $postId = $post instanceof Post ? $post->id : $post;

        return $this->postIdsFor($coordinator, $at)->contains((int) $postId);
    }

    public function canOperateOnLegacyWorkPoint(CoordinatorProfile|User|int $coordinator, WorkPoint|int $workPoint, CarbonInterface|string|null $at = null): bool
    {
        $workPointId = $workPoint instanceof WorkPoint ? $workPoint->id : $workPoint;

        return $this->legacyWorkPointIdsFor($coordinator, $at)->contains((int) $workPointId);
    }

    public function matchingAssignmentFor(
        CoordinatorProfile|User|int $coordinator,
        ?int $siteId = null,
        ?int $postId = null,
        CarbonInterface|string|null $at = null,
    ): ?CoordinatorScopeAssignment {
        $assignments = $this->assignmentsFor($coordinator, $at);

        if ($postId !== null) {
            $postAssignment = $assignments
                ->where('scope_type', CoordinatorScopeAssignment::SCOPE_TYPE_POST)
                ->first(fn (CoordinatorScopeAssignment $assignment): bool => (int) $assignment->post_id === $postId);

            if ($postAssignment) {
                return $postAssignment;
            }
        }

        if ($siteId !== null) {
            $siteAssignment = $assignments
                ->where('scope_type', CoordinatorScopeAssignment::SCOPE_TYPE_SITE)
                ->first(fn (CoordinatorScopeAssignment $assignment): bool => (int) $assignment->site_id === $siteId);

            if ($siteAssignment) {
                return $siteAssignment;
            }
        }

        if ($siteId !== null) {
            $site = Site::query()->find($siteId);

            if ($site?->zone_id) {
                return $assignments
                    ->where('scope_type', CoordinatorScopeAssignment::SCOPE_TYPE_ZONE)
                    ->first(fn (CoordinatorScopeAssignment $assignment): bool => (int) $assignment->zone_id === (int) $site->zone_id);
            }
        }

        if ($postId !== null) {
            $post = Post::query()->find($postId);

            if ($post?->zone_id) {
                return $assignments
                    ->where('scope_type', CoordinatorScopeAssignment::SCOPE_TYPE_ZONE)
                    ->first(fn (CoordinatorScopeAssignment $assignment): bool => (int) $assignment->zone_id === (int) $post->zone_id);
            }
        }

        return null;
    }

    private function resolveCoordinatorProfile(CoordinatorProfile|User|int $coordinator): CoordinatorProfile
    {
        if ($coordinator instanceof CoordinatorProfile) {
            return $coordinator;
        }

        if ($coordinator instanceof User) {
            if (! $coordinator->coordinatorProfile) {
                throw new InvalidArgumentException('El usuario no tiene perfil de coordinador.');
            }

            return $coordinator->coordinatorProfile;
        }

        $profile = CoordinatorProfile::query()->find($coordinator);

        if (! $profile) {
            throw new InvalidArgumentException('No se encontro el perfil de coordinador solicitado.');
        }

        return $profile;
    }
}
