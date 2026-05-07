<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CoordinatorAssignAgentRequest;
use App\Http\Requests\Api\CoordinatorManualAttendanceRequest;
use App\Models\AgentAssignment;
use App\Models\AgentProfile;
use App\Models\AttendanceRecord;
use App\Models\ManualAttendanceLog;
use App\Models\User;
use App\Services\CoordinatorScopeResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CoordinatorController extends Controller
{
    public function agents(Request $request): JsonResponse
    {
        /** @var User $coordinator */
        $coordinator = $request->user();
        $visibleAgentIds = app(CoordinatorScopeResolver::class)->visibleAgentUserIdsFor($coordinator);

        $agents = User::query()
            ->with(['roles', 'agentProfile'])
            ->whereHas('roles', fn ($query) => $query->where('name', 'agent'))
            ->whereIn('id', $visibleAgentIds->all() ?: [0])
            ->paginate(20);

        return response()->json($agents);
    }

    public function storeAgent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'username' => ['nullable', 'string', 'max:255', Rule::unique('users', 'username')],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'min:8'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'document_type' => ['nullable', 'string', 'max:30'],
            'document_number' => ['nullable', 'string', 'max:50'],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('agent_profiles', 'code')],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'hire_date' => ['nullable', 'date'],
        ]);

        $agent = DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'] ?? null,
                'username' => $validated['username'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'is_active' => true,
            ]);

            $user->assignRole('agent');

            AgentProfile::create([
                'user_id' => $user->id,
                'company_id' => $validated['company_id'] ?? null,
                'document_type' => $validated['document_type'] ?? null,
                'document_number' => $validated['document_number'] ?? null,
                'code' => $validated['code'] ?? null,
                'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $validated['emergency_contact_phone'] ?? null,
                'hire_date' => $validated['hire_date'] ?? null,
                'is_active' => true,
            ]);

            return $user->load(['roles', 'agentProfile']);
        });

        return response()->json([
            'message' => 'Agente creado correctamente.',
            'agent' => $agent,
        ], 201);
    }

    public function assignAgent(CoordinatorAssignAgentRequest $request): JsonResponse
    {
        /** @var User $coordinator */
        $coordinator = $request->user();
        $validated = $request->validated();
        $scopeResolver = app(CoordinatorScopeResolver::class);

        $agent = User::findOrFail($validated['agent_id']);

        if (! $agent->hasRole('agent')) {
            return response()->json([
                'message' => 'El usuario seleccionado no tiene rol de agente.',
            ], 422);
        }

        $overlappingAssignmentExists = AgentAssignment::query()
            ->where('agent_id', $validated['agent_id'])
            ->where('is_active', true)
            ->when(
                isset($validated['shift_id']),
                fn ($query) => $query->where('shift_id', $validated['shift_id']),
                fn ($query) => $query->whereNull('shift_id'),
            )
            ->where(function ($query) use ($validated): void {
                $query->whereNull('assigned_until')
                    ->orWhere('assigned_until', '>=', $validated['assigned_from']);
            })
            ->exists();

        if ($overlappingAssignmentExists) {
            return response()->json([
                'message' => 'El agente ya tiene una asignacion activa para ese turno o franja.',
            ], 422);
        }

        if (! $scopeResolver->canOperateOnLegacyWorkPoint($coordinator, (int) $validated['work_point_id'])) {
            return response()->json([
                'message' => 'El coordinador no tiene cobertura vigente sobre ese punto legacy.',
            ], 403);
        }

        $assignment = AgentAssignment::create([
            'agent_id' => $validated['agent_id'],
            'work_point_id' => $validated['work_point_id'],
            'coordinator_id' => $coordinator->id,
            'shift_id' => $validated['shift_id'] ?? null,
            'assigned_from' => $validated['assigned_from'],
            'assigned_until' => $validated['assigned_until'] ?? null,
            'is_active' => true,
            'notes' => $validated['notes'] ?? null,
            'created_by_user_id' => $coordinator->id,
        ]);

        return response()->json([
            'message' => 'Asignacion registrada correctamente.',
            'assignment' => $assignment->load(['agent', 'workPoint', 'shift']),
        ], 201);
    }

    public function manualAttendance(CoordinatorManualAttendanceRequest $request): JsonResponse
    {
        /** @var User $coordinator */
        $coordinator = $request->user();
        $validated = $request->validated();
        $agent = User::findOrFail($validated['agent_id']);
        $scopeResolver = app(CoordinatorScopeResolver::class);

        if (! $agent->hasRole('agent')) {
            return response()->json([
                'message' => 'El usuario seleccionado no tiene rol de agente.',
            ], 422);
        }

        $visibleAgentIds = $scopeResolver->visibleAgentUserIdsFor($coordinator);
        $canOperateOnWorkPoint = $scopeResolver->canOperateOnLegacyWorkPoint($coordinator, (int) $validated['work_point_id']);

        if (! $visibleAgentIds->contains((int) $validated['agent_id']) || ! $canOperateOnWorkPoint) {
            return response()->json([
                'message' => 'El coordinador no tiene alcance sobre ese agente.',
            ], 403);
        }

        $ipAddress = $request->ip();
        $userAgent = $request->userAgent();

        $attendance = DB::transaction(function () use ($coordinator, $validated, $ipAddress, $userAgent): AttendanceRecord {
            $attendance = AttendanceRecord::create([
                'agent_id' => $validated['agent_id'],
                'work_point_id' => $validated['work_point_id'],
                'shift_id' => $validated['shift_id'] ?? null,
                'type' => $validated['type'],
                'marked_at' => $validated['marked_at'],
                'latitude' => $validated['latitude'] ?? 0,
                'longitude' => $validated['longitude'] ?? 0,
                'distance_meters' => 0,
                'status' => 'manual',
                'source' => 'coordinator_panel',
                'marked_by_user_id' => $coordinator->id,
                'reason' => $validated['reason'],
                'device_id' => null,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]);

            ManualAttendanceLog::create([
                'attendance_record_id' => $attendance->id,
                'coordinator_id' => $coordinator->id,
                'agent_id' => $validated['agent_id'],
                'action_type' => $validated['type'],
                'reason' => $validated['reason'],
                'metadata_json' => [
                    'shift_id' => $validated['shift_id'] ?? null,
                    'latitude' => $validated['latitude'] ?? null,
                    'longitude' => $validated['longitude'] ?? null,
                ],
            ]);

            return $attendance;
        });

        return response()->json([
            'message' => 'Marcacion manual registrada correctamente.',
            'attendance' => $attendance,
        ], 201);
    }

    public function attendance(Request $request): JsonResponse
    {
        /** @var User $coordinator */
        $coordinator = $request->user();
        $workPointIds = app(CoordinatorScopeResolver::class)->legacyWorkPointIdsFor($coordinator);

        $attendance = AttendanceRecord::query()
            ->with(['agent', 'workPoint', 'shift'])
            ->whereIn('work_point_id', $workPointIds->all() ?: [0])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest('marked_at')
            ->paginate(20);

        return response()->json($attendance);
    }
}
