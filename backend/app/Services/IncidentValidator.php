<?php

namespace App\Services;

use App\Models\AgentAssignment;
use App\Models\CoordinatorProfile;
use App\Models\Incident;
use App\Models\Post;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class IncidentValidator
{
    public function __construct(
        private readonly CoordinatorScopeResolver $scopeResolver,
    ) {
    }

    public function validate(Incident $incident): void
    {
        $this->validateReporter($incident);
        $this->normalizeLocation($incident);
        $this->validateStructure($incident);
        $this->validateReporterScope($incident);
    }

    private function validateReporter(Incident $incident): void
    {
        $reporter = User::query()->find($incident->reporter_user_id);

        if (! $reporter) {
            throw ValidationException::withMessages([
                'reporter_user_id' => 'El reportante seleccionado no existe.',
            ]);
        }

        if (! $incident->company_id) {
            throw ValidationException::withMessages([
                'company_id' => 'La empresa es obligatoria.',
            ]);
        }

        if ($reporter->coordinatorProfile) {
            $incident->coordinator_id = $reporter->coordinatorProfile->id;

            if ((int) $reporter->coordinatorProfile->company_id !== (int) $incident->company_id) {
                throw ValidationException::withMessages([
                    'reporter_user_id' => 'El coordinador reportante no pertenece a la empresa indicada.',
                ]);
            }
        }

        if ($reporter->agentProfile) {
            $incident->agent_id = $reporter->id;

            if ((int) $reporter->agentProfile->company_id !== (int) $incident->company_id) {
                throw ValidationException::withMessages([
                    'reporter_user_id' => 'El agente reportante no pertenece a la empresa indicada.',
                ]);
            }
        }
    }

    private function normalizeLocation(Incident $incident): void
    {
        if (! $incident->site_id && $incident->post_id) {
            $post = Post::query()->find($incident->post_id);

            if ($post) {
                $incident->site_id = $post->site_id;
            }
        }
    }

    private function validateStructure(Incident $incident): void
    {
        if ($incident->site_id) {
            $site = Site::query()->find($incident->site_id);

            if (! $site) {
                throw ValidationException::withMessages([
                    'site_id' => 'La sede seleccionada no existe.',
                ]);
            }

            if ((int) $site->company_id !== (int) $incident->company_id) {
                throw ValidationException::withMessages([
                    'site_id' => 'La sede debe pertenecer a la misma empresa de la incidencia.',
                ]);
            }
        }

        if ($incident->post_id) {
            $post = Post::query()->find($incident->post_id);

            if (! $post) {
                throw ValidationException::withMessages([
                    'post_id' => 'El puesto seleccionado no existe.',
                ]);
            }

            if ((int) $post->company_id !== (int) $incident->company_id) {
                throw ValidationException::withMessages([
                    'post_id' => 'El puesto debe pertenecer a la misma empresa de la incidencia.',
                ]);
            }

            if ($incident->site_id && (int) $post->site_id !== (int) $incident->site_id) {
                throw ValidationException::withMessages([
                    'post_id' => 'El puesto seleccionado no pertenece a la sede indicada.',
                ]);
            }
        }
    }

    private function validateReporterScope(Incident $incident): void
    {
        $reporter = User::query()->with(['coordinatorProfile', 'agentProfile'])->findOrFail($incident->reporter_user_id);

        if ($reporter->coordinatorProfile) {
            $this->validateCoordinatorScope($incident, $reporter);

            return;
        }

        if ($reporter->agentProfile) {
            $this->validateAgentScope($incident, $reporter);
        }
    }

    private function validateCoordinatorScope(Incident $incident, User $reporter): void
    {
        if (! $incident->site_id && ! $incident->post_id) {
            throw ValidationException::withMessages([
                'site_id' => 'La incidencia de coordinador debe estar asociada al menos a una sede o puesto.',
            ]);
        }

        if ($incident->post_id && ! $this->scopeResolver->canOperateOnPost($reporter, (int) $incident->post_id, $incident->occurred_at)) {
            throw ValidationException::withMessages([
                'post_id' => 'El coordinador no tiene cobertura vigente sobre ese puesto.',
            ]);
        }

        if (! $incident->post_id && $incident->site_id && ! $this->scopeResolver->canOperateOnSite($reporter, (int) $incident->site_id, $incident->occurred_at)) {
            throw ValidationException::withMessages([
                'site_id' => 'El coordinador no tiene cobertura vigente sobre esa sede.',
            ]);
        }
    }

    private function validateAgentScope(Incident $incident, User $reporter): void
    {
        if (! $incident->site_id && ! $incident->post_id) {
            throw ValidationException::withMessages([
                'site_id' => 'La incidencia de agente requiere sede o puesto mientras el flujo siga en compatibilidad legacy.',
            ]);
        }

        $assignment = AgentAssignment::query()
            ->with('workPoint.legacyPost')
            ->where('agent_id', $reporter->id)
            ->where('is_active', true)
            ->where('assigned_from', '<=', $incident->occurred_at)
            ->where(function (Builder $query) use ($incident): void {
                $query->whereNull('assigned_until')
                    ->orWhere('assigned_until', '>=', $incident->occurred_at);
            })
            ->latest('assigned_from')
            ->first();

        if (! $assignment || ! $assignment->workPoint?->legacyPost) {
            throw ValidationException::withMessages([
                'agent_id' => 'No se pudo vincular la incidencia del agente a una asignacion legacy vigente con puesto mapeado.',
            ]);
        }

        $legacyPost = $assignment->workPoint->legacyPost;

        if ($incident->post_id && (int) $incident->post_id !== (int) $legacyPost->id) {
            throw ValidationException::withMessages([
                'post_id' => 'El agente solo puede reportar incidencias sobre su puesto legacy vigente.',
            ]);
        }

        if ($incident->site_id && (int) $incident->site_id !== (int) $legacyPost->site_id) {
            throw ValidationException::withMessages([
                'site_id' => 'El agente solo puede reportar incidencias sobre la sede de su asignacion legacy vigente.',
            ]);
        }
    }
}
