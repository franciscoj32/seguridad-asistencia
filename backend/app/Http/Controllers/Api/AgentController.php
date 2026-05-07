<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AttendanceMarkRequest;
use App\Models\AgentAssignment;
use App\Models\AttendanceRecord;
use App\Models\Device;
use App\Models\User;
use App\Services\GeoFenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgentController extends Controller
{
    public function __construct(
        private readonly GeoFenceService $geoFenceService,
    ) {
    }

    public function dashboard(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $assignment = $this->activeAssignment($user);
        $lastAttendance = AttendanceRecord::query()
            ->where('agent_id', $user->id)
            ->latest('marked_at')
            ->first();

        return response()->json([
            'assignment' => $assignment,
            'last_attendance' => $lastAttendance,
            'has_open_check_in' => $this->hasOpenCheckIn($user),
        ]);
    }

    public function currentAssignment(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'assignment' => $this->activeAssignment($user),
        ]);
    }

    public function attendanceHistory(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $attendance = AttendanceRecord::query()
            ->with(['workPoint', 'shift'])
            ->where('agent_id', $user->id)
            ->latest('marked_at')
            ->paginate(20);

        return response()->json($attendance);
    }

    public function checkIn(AttendanceMarkRequest $request): JsonResponse
    {
        return $this->markAttendance($request, 'check_in');
    }

    public function checkOut(AttendanceMarkRequest $request): JsonResponse
    {
        return $this->markAttendance($request, 'check_out');
    }

    private function markAttendance(AttendanceMarkRequest $request, string $type): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        return DB::transaction(function () use ($request, $user, $validated, $type): JsonResponse {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $assignment = $this->activeAssignment($user);

            if (! $assignment) {
                return response()->json([
                    'message' => 'El agente no tiene una asignacion activa.',
                ], 422);
            }

            $lastSuccessfulAttendance = $this->lastSuccessfulAttendance($user);

            if ($type === 'check_in' && $lastSuccessfulAttendance?->type === 'check_in') {
                return response()->json([
                    'message' => 'No se puede marcar ingreso dos veces seguidas.',
                ], 422);
            }

            if ($type === 'check_out' && $lastSuccessfulAttendance?->type !== 'check_in') {
                return response()->json([
                    'message' => 'No existe un ingreso abierto para marcar salida.',
                ], 422);
            }

            $device = $this->resolveDevice($user, $validated['device_uuid'] ?? null);
            $location = $this->geoFenceService->validateAttendanceLocation(
                $assignment,
                (float) $validated['latitude'],
                (float) $validated['longitude'],
            );

            $status = $location['inside_allowed_radius'] ? 'valid' : 'out_of_range';

            $attendance = AttendanceRecord::create([
                'agent_id' => $user->id,
                'work_point_id' => $assignment->work_point_id,
                'shift_id' => $assignment->shift_id,
                'type' => $type,
                'marked_at' => now(),
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'distance_meters' => $location['distance_meters'],
                'status' => $status,
                'source' => 'mobile_app',
                'marked_by_user_id' => null,
                'reason' => null,
                'device_id' => $device?->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            if (! $location['inside_allowed_radius']) {
                return response()->json([
                    'message' => 'La ubicacion esta fuera del radio permitido.',
                    'attendance' => $attendance,
                ], 422);
            }

            return response()->json([
                'message' => $type === 'check_in'
                    ? 'Ingreso registrado correctamente.'
                    : 'Salida registrada correctamente.',
                'attendance' => $attendance,
            ], 201);
        });
    }

    private function activeAssignment(User $user): ?AgentAssignment
    {
        return AgentAssignment::query()
            ->with(['workPoint', 'shift'])
            ->where('agent_id', $user->id)
            ->where('is_active', true)
            ->where('assigned_from', '<=', now())
            ->where(function ($query): void {
                $query->whereNull('assigned_until')
                    ->orWhere('assigned_until', '>=', now());
            })
            ->latest('assigned_from')
            ->first();
    }

    private function hasOpenCheckIn(User $user): bool
    {
        $lastSuccessfulAttendance = $this->lastSuccessfulAttendance($user);

        return $lastSuccessfulAttendance?->type === 'check_in';
    }

    private function lastSuccessfulAttendance(User $user): ?AttendanceRecord
    {
        return AttendanceRecord::query()
            ->where('agent_id', $user->id)
            ->whereIn('status', ['valid', 'manual', 'observed'])
            ->orderByDesc('marked_at')
            ->orderByDesc('id')
            ->first();
    }

    private function resolveDevice(User $user, ?string $deviceUuid): ?Device
    {
        if (! $deviceUuid) {
            return null;
        }

        return $user->devices()->where('device_uuid', $deviceUuid)->first();
    }
}
