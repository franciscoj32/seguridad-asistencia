<?php

namespace App\Services;

use App\Models\AgentAssignment;
use App\Models\AttendanceRecord;
use App\Models\Incident;
use App\Models\OperationalAlert;
use App\Models\Post;
use App\Models\Shift;
use App\Models\WorkPoint;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class OperationalAlertGenerator
{
    private const EARLY_CHECKOUT_THRESHOLD_MINUTES = 30;

    public function fromCriticalIncident(Incident $incident): ?OperationalAlert
    {
        if ($incident->severity !== Incident::SEVERITY_CRITICAL) {
            return null;
        }

        return $this->firstOrCreateActiveAlert(
            type: 'incidente_critico',
            source: $incident,
            defaults: [
                'company_id' => $incident->company_id,
                'severity' => OperationalAlert::SEVERITY_CRITICAL,
                'title' => 'Incidente critico reportado',
                'message' => sprintf('Se registro una incidencia critica: %s', mb_strimwidth($incident->description, 0, 140, '...')),
                'site_id' => $incident->site_id,
                'post_id' => $incident->post_id,
                'agent_id' => $incident->agent_id,
                'coordinator_id' => $incident->coordinator_id,
                'triggered_at' => $incident->occurred_at,
                'metadata_json' => [
                    'incident_type' => $incident->type,
                    'incident_status' => $incident->status,
                ],
            ],
        );
    }

    public function fromEarlyCheckout(AttendanceRecord $attendance): ?OperationalAlert
    {
        if ($attendance->type !== 'check_out' || ! $attendance->shift) {
            return null;
        }

        $expectedEnd = $this->expectedShiftEnd($attendance);

        if (! $expectedEnd) {
            return null;
        }

        $minutesEarly = $attendance->marked_at->diffInMinutes($expectedEnd, false) * -1;

        if ($attendance->marked_at->gte($expectedEnd->copy()->subMinutes(self::EARLY_CHECKOUT_THRESHOLD_MINUTES))) {
            return null;
        }

        $post = $attendance->workPoint?->legacyPost;
        $companyId = $post?->company_id ?? $attendance->workPoint?->company_id;

        if (! $companyId) {
            return null;
        }

        return $this->firstOrCreateActiveAlert(
            type: 'salida_anticipada',
            source: $attendance,
            defaults: [
                'company_id' => $companyId,
                'severity' => OperationalAlert::SEVERITY_WARNING,
                'title' => 'Salida anticipada detectada',
                'message' => 'Se detecto una salida antes del horario esperado del turno.',
                'site_id' => $post?->site_id,
                'post_id' => $post?->id,
                'agent_id' => $attendance->agent_id,
                'triggered_at' => $attendance->marked_at,
                'metadata_json' => [
                    'expected_shift_end' => $expectedEnd->toDateTimeString(),
                    'minutes_early' => abs($minutesEarly),
                    'attendance_status' => $attendance->status,
                ],
            ],
        );
    }

    /**
     * @return Collection<int, OperationalAlert>
     */
    public function generateUncoveredPostAlerts(?Carbon $at = null): Collection
    {
        $at ??= now();
        $alerts = collect();

        Post::query()
            ->with(['site', 'legacyWorkPoint'])
            ->where('is_active', true)
            ->whereNotNull('legacy_work_point_id')
            ->orderBy('id')
            ->chunk(100, function ($posts) use (&$alerts, $at): void {
                foreach ($posts as $post) {
                    $hasCoverage = AgentAssignment::query()
                        ->where('work_point_id', $post->legacy_work_point_id)
                        ->where('is_active', true)
                        ->where('assigned_from', '<=', $at)
                        ->where(function ($query) use ($at): void {
                            $query->whereNull('assigned_until')
                                ->orWhere('assigned_until', '>=', $at);
                        })
                        ->exists();

                    if ($hasCoverage) {
                        continue;
                    }

                    $alert = $this->firstOrCreateActiveAlert(
                        type: 'puesto_sin_cobertura',
                        source: $post,
                        defaults: [
                            'company_id' => $post->company_id,
                            'severity' => OperationalAlert::SEVERITY_HIGH,
                            'title' => 'Puesto sin cobertura activa',
                            'message' => 'No se encontro una asignacion activa sobre el puesto en compatibilidad legacy.',
                            'site_id' => $post->site_id,
                            'post_id' => $post->id,
                            'triggered_at' => $at,
                            'metadata_json' => [
                                'legacy_work_point_id' => $post->legacy_work_point_id,
                            ],
                        ],
                    );

                    if ($alert) {
                        $alerts->push($alert);
                    }
                }
            });

        return $alerts;
    }

    public function firstOrCreateActiveAlert(string $type, Model $source, array $defaults): ?OperationalAlert
    {
        $existing = OperationalAlert::query()
            ->where('type', $type)
            ->where('source_type', $source::class)
            ->where('source_id', $source->getKey())
            ->whereNotIn('status', [
                OperationalAlert::STATUS_RESOLVED,
                OperationalAlert::STATUS_DISMISSED,
            ])
            ->first();

        if ($existing) {
            return $existing;
        }

        return OperationalAlert::query()->create([
            'type' => $type,
            'source_type' => $source::class,
            'source_id' => $source->getKey(),
            'status' => OperationalAlert::STATUS_OPEN,
        ] + $defaults);
    }

    private function expectedShiftEnd(AttendanceRecord $attendance): ?Carbon
    {
        /** @var Shift|null $shift */
        $shift = $attendance->shift;

        if (! $shift) {
            return null;
        }

        $markedAt = $attendance->marked_at->copy();
        $end = Carbon::parse($markedAt->toDateString().' '.$shift->end_time);

        if (! $shift->crosses_midnight) {
            return $end;
        }

        $endTime = Carbon::parse($shift->end_time);

        if ($markedAt->format('H:i:s') <= $endTime->format('H:i:s')) {
            return $end;
        }

        return $end->addDay();
    }
}
