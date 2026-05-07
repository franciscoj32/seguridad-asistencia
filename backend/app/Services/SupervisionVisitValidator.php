<?php

namespace App\Services;

use App\Models\CoordinatorProfile;
use App\Models\CoordinatorScopeAssignment;
use App\Models\Post;
use App\Models\Site;
use App\Models\SupervisionVisit;
use Illuminate\Validation\ValidationException;

class SupervisionVisitValidator
{
    public function __construct(
        private readonly CoordinatorScopeResolver $scopeResolver,
    ) {
    }

    public function validate(SupervisionVisit $visit): void
    {
        $this->validateCoordinatorCompany($visit);
        $this->validateStructureConsistency($visit);
        $this->validateCoverage($visit);
        $this->attachScopeAssignment($visit);
    }

    private function validateCoordinatorCompany(SupervisionVisit $visit): void
    {
        $coordinator = CoordinatorProfile::query()->find($visit->coordinator_id);

        if (! $coordinator) {
            throw ValidationException::withMessages([
                'coordinator_id' => 'El coordinador seleccionado no existe.',
            ]);
        }

        if ((int) $coordinator->company_id !== (int) $visit->company_id) {
            throw ValidationException::withMessages([
                'coordinator_id' => 'No se puede registrar supervision fuera de la empresa del coordinador.',
            ]);
        }
    }

    private function validateStructureConsistency(SupervisionVisit $visit): void
    {
        $site = Site::query()->find($visit->site_id);

        if (! $site) {
            throw ValidationException::withMessages([
                'site_id' => 'La sede seleccionada no existe.',
            ]);
        }

        if ((int) $site->company_id !== (int) $visit->company_id) {
            throw ValidationException::withMessages([
                'site_id' => 'La sede debe pertenecer a la misma empresa de la supervision.',
            ]);
        }

        if (! $visit->post_id) {
            return;
        }

        $post = Post::query()->find($visit->post_id);

        if (! $post) {
            throw ValidationException::withMessages([
                'post_id' => 'El puesto seleccionado no existe.',
            ]);
        }

        if ((int) $post->company_id !== (int) $visit->company_id) {
            throw ValidationException::withMessages([
                'post_id' => 'El puesto debe pertenecer a la misma empresa de la supervision.',
            ]);
        }

        if ((int) $post->site_id !== (int) $visit->site_id) {
            throw ValidationException::withMessages([
                'post_id' => 'El puesto seleccionado no pertenece a la sede indicada.',
            ]);
        }
    }

    private function validateCoverage(SupervisionVisit $visit): void
    {
        $coordinator = CoordinatorProfile::query()->findOrFail($visit->coordinator_id);

        if ($visit->post_id) {
            if (! $this->scopeResolver->canOperateOnPost($coordinator, (int) $visit->post_id, $visit->visited_at)) {
                throw ValidationException::withMessages([
                    'post_id' => 'El coordinador no tiene cobertura vigente sobre ese puesto.',
                ]);
            }

            return;
        }

        if (! $this->scopeResolver->canOperateOnSite($coordinator, (int) $visit->site_id, $visit->visited_at)) {
            throw ValidationException::withMessages([
                'site_id' => 'El coordinador no tiene cobertura vigente sobre esa sede.',
            ]);
        }
    }

    private function attachScopeAssignment(SupervisionVisit $visit): void
    {
        $coordinator = CoordinatorProfile::query()->findOrFail($visit->coordinator_id);

        $assignment = $this->scopeResolver->matchingAssignmentFor(
            $coordinator,
            siteId: (int) $visit->site_id,
            postId: $visit->post_id ? (int) $visit->post_id : null,
            at: $visit->visited_at,
        );

        if ($assignment) {
            $visit->coordinator_scope_assignment_id = $assignment->id;
        }
    }
}
