<?php

namespace App\Services;

use App\Models\CoordinatorProfile;
use App\Models\CoordinatorScopeAssignment;
use App\Models\Post;
use App\Models\Site;
use App\Models\Zone;
use Illuminate\Validation\ValidationException;

class CoordinatorScopeAssignmentValidator
{
    public function validate(CoordinatorScopeAssignment $assignment): void
    {
        $this->validateWindow($assignment);
        $this->validateCoordinatorCompany($assignment);
        $this->validateScopeTarget($assignment);
        $this->validateOverlaps($assignment);
    }

    private function validateWindow(CoordinatorScopeAssignment $assignment): void
    {
        if ($assignment->ends_at !== null && $assignment->starts_at !== null && $assignment->ends_at->lt($assignment->starts_at)) {
            throw ValidationException::withMessages([
                'ends_at' => 'La fecha final no puede ser anterior a la fecha inicial.',
            ]);
        }
    }

    private function validateCoordinatorCompany(CoordinatorScopeAssignment $assignment): void
    {
        $coordinator = CoordinatorProfile::query()->find($assignment->coordinator_id);

        if (! $coordinator) {
            throw ValidationException::withMessages([
                'coordinator_id' => 'El coordinador seleccionado no existe.',
            ]);
        }

        if ((int) $coordinator->company_id !== (int) $assignment->company_id) {
            throw ValidationException::withMessages([
                'coordinator_id' => 'No se puede asignar cobertura fuera de la empresa del coordinador.',
            ]);
        }
    }

    private function validateScopeTarget(CoordinatorScopeAssignment $assignment): void
    {
        $messages = match ($assignment->scope_type) {
            CoordinatorScopeAssignment::SCOPE_TYPE_ZONE => $this->validateZoneScope($assignment),
            CoordinatorScopeAssignment::SCOPE_TYPE_SITE => $this->validateSiteScope($assignment),
            CoordinatorScopeAssignment::SCOPE_TYPE_POST => $this->validatePostScope($assignment),
            default => ['scope_type' => 'El tipo de cobertura seleccionado no es valido.'],
        };

        if ($messages !== []) {
            throw ValidationException::withMessages($messages);
        }
    }

    private function validateZoneScope(CoordinatorScopeAssignment $assignment): array
    {
        $messages = [];

        if (! $assignment->zone_id) {
            $messages['zone_id'] = 'Debe seleccionar una zona para este tipo de cobertura.';
        }

        if ($assignment->site_id || $assignment->post_id) {
            $messages['scope_type'] = 'La cobertura por zona no debe incluir sede ni puesto directo.';
        }

        $zone = $assignment->zone_id ? Zone::query()->find($assignment->zone_id) : null;

        if ($zone && (int) $zone->company_id !== (int) $assignment->company_id) {
            $messages['zone_id'] = 'La zona debe pertenecer a la misma empresa de la cobertura.';
        }

        return $messages;
    }

    private function validateSiteScope(CoordinatorScopeAssignment $assignment): array
    {
        $messages = [];

        if (! $assignment->site_id) {
            $messages['site_id'] = 'Debe seleccionar una sede para este tipo de cobertura.';
        }

        if ($assignment->zone_id || $assignment->post_id) {
            $messages['scope_type'] = 'La cobertura por sede no debe incluir zona ni puesto directo.';
        }

        $site = $assignment->site_id ? Site::query()->find($assignment->site_id) : null;

        if ($site && (int) $site->company_id !== (int) $assignment->company_id) {
            $messages['site_id'] = 'La sede debe pertenecer a la misma empresa de la cobertura.';
        }

        return $messages;
    }

    private function validatePostScope(CoordinatorScopeAssignment $assignment): array
    {
        $messages = [];

        if (! $assignment->post_id) {
            $messages['post_id'] = 'Debe seleccionar un puesto para este tipo de cobertura.';
        }

        if ($assignment->zone_id || $assignment->site_id) {
            $messages['scope_type'] = 'La cobertura por puesto no debe incluir zona ni sede directa.';
        }

        $post = $assignment->post_id ? Post::query()->find($assignment->post_id) : null;

        if ($post && (int) $post->company_id !== (int) $assignment->company_id) {
            $messages['post_id'] = 'El puesto debe pertenecer a la misma empresa de la cobertura.';
        }

        return $messages;
    }

    private function validateOverlaps(CoordinatorScopeAssignment $assignment): void
    {
        $targetColumn = match ($assignment->scope_type) {
            CoordinatorScopeAssignment::SCOPE_TYPE_ZONE => 'zone_id',
            CoordinatorScopeAssignment::SCOPE_TYPE_SITE => 'site_id',
            CoordinatorScopeAssignment::SCOPE_TYPE_POST => 'post_id',
            default => null,
        };

        if (! $targetColumn || ! $assignment->{$targetColumn}) {
            return;
        }

        $query = CoordinatorScopeAssignment::query()
            ->where('company_id', $assignment->company_id)
            ->where('coordinator_id', $assignment->coordinator_id)
            ->where('scope_type', $assignment->scope_type)
            ->where($targetColumn, $assignment->{$targetColumn})
            ->whereIn('assignment_status', [
                CoordinatorScopeAssignment::STATUS_VIGENTE,
                CoordinatorScopeAssignment::STATUS_SUSPENDIDO,
            ]);

        if ($assignment->exists) {
            $query->whereKeyNot($assignment->getKey());
        }

        $startsAt = $assignment->starts_at;
        $endsAt = $assignment->ends_at;

        $query->where(function ($overlap) use ($startsAt, $endsAt): void {
            if ($endsAt) {
                $overlap->where('starts_at', '<=', $endsAt);
            }

            $overlap->where(function ($window) use ($startsAt): void {
                $window->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $startsAt);
            });
        });

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'starts_at' => 'Ya existe una cobertura solapada para el mismo coordinador y alcance.',
            ]);
        }
    }
}
