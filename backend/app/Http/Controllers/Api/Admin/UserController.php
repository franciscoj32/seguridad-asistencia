<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AgentProfile;
use App\Models\CoordinatorProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $users = User::query()
            ->with(['roles', 'agentProfile', 'coordinatorProfile'])
            ->orderBy('name')
            ->paginate(20);

        return response()->json($users);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateUser($request);

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'] ?? null,
                'username' => $validated['username'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $user->syncRoles($validated['roles']);
            $this->syncProfiles($user, $validated);

            return $user->load(['roles', 'agentProfile', 'coordinatorProfile']);
        });

        return response()->json($user, 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json($user->load(['roles', 'agentProfile', 'coordinatorProfile']));
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $this->validateUser($request, $user);

        $user = DB::transaction(function () use ($user, $validated): User {
            $user->fill([
                'name' => $validated['name'] ?? $user->name,
                'email' => $validated['email'] ?? $user->email,
                'username' => $validated['username'] ?? $user->username,
                'phone' => $validated['phone'] ?? $user->phone,
                'is_active' => $validated['is_active'] ?? $user->is_active,
            ]);

            if (! empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
            }

            $user->save();

            if (isset($validated['roles'])) {
                $user->syncRoles($validated['roles']);
            }

            $this->syncProfiles($user, $validated);

            return $user->load(['roles', 'agentProfile', 'coordinatorProfile']);
        });

        return response()->json($user);
    }

    public function destroy(User $user): JsonResponse
    {
        $user->delete();

        return response()->json(status: 204);
    }

    private function validateUser(Request $request, ?User $user = null): array
    {
        $userId = $user?->id;

        return $request->validate([
            'name' => [$user ? 'sometimes' : 'required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'username' => ['nullable', 'string', 'max:255', Rule::unique('users', 'username')->ignore($userId)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($userId)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
            'roles' => [$user ? 'sometimes' : 'required', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'company_id' => ['nullable', 'exists:companies,id'],
        ]);
    }

    private function syncProfiles(User $user, array $validated): void
    {
        if ($user->hasRole('agent')) {
            AgentProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'company_id' => $validated['company_id'] ?? null,
                    'is_active' => $validated['is_active'] ?? true,
                ],
            );
        }

        if ($user->hasRole('coordinator')) {
            CoordinatorProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'company_id' => $validated['company_id'] ?? null,
                    'is_active' => $validated['is_active'] ?? true,
                ],
            );
        }
    }
}
