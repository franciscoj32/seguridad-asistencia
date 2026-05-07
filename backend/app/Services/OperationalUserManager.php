<?php

namespace App\Services;

use App\Models\AgentProfile;
use App\Models\CoordinatorProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class OperationalUserManager
{
    public function createAgent(array $data): AgentProfile
    {
        return DB::transaction(function () use ($data): AgentProfile {
            $user = User::query()->create($this->extractUserData($data, true));
            $user->syncRoles(['agent']);

            return AgentProfile::query()->create([
                'user_id' => $user->id,
                ...$this->extractAgentProfileData($data),
            ]);
        });
    }

    public function updateAgent(AgentProfile $profile, array $data): AgentProfile
    {
        return DB::transaction(function () use ($profile, $data): AgentProfile {
            $userData = $this->extractUserData($data, false);
            if (blank($userData['password'] ?? null)) {
                unset($userData['password']);
            }

            $profile->user->update($userData);
            $profile->user->syncRoles(['agent']);
            $profile->update($this->extractAgentProfileData($data));

            return $profile->fresh(['user', 'company']);
        });
    }

    public function createCoordinator(array $data): CoordinatorProfile
    {
        return DB::transaction(function () use ($data): CoordinatorProfile {
            $user = User::query()->create($this->extractUserData($data, true));
            $user->syncRoles(['coordinator']);

            return CoordinatorProfile::query()->create([
                'user_id' => $user->id,
                ...$this->extractCoordinatorProfileData($data),
            ]);
        });
    }

    public function updateCoordinator(CoordinatorProfile $profile, array $data): CoordinatorProfile
    {
        return DB::transaction(function () use ($profile, $data): CoordinatorProfile {
            $userData = $this->extractUserData($data, false);
            if (blank($userData['password'] ?? null)) {
                unset($userData['password']);
            }

            $profile->user->update($userData);
            $profile->user->syncRoles(['coordinator']);
            $profile->update($this->extractCoordinatorProfileData($data));

            return $profile->fresh(['user', 'company']);
        });
    }

    private function extractUserData(array $data, bool $includePassword): array
    {
        $userData = Arr::only($data, [
            'name',
            'email',
            'username',
            'phone',
            'password',
            'is_active',
        ]);

        if (! $includePassword && blank($userData['password'] ?? null)) {
            unset($userData['password']);
        }

        return $userData;
    }

    private function extractAgentProfileData(array $data): array
    {
        return Arr::only($data, [
            'company_id',
            'document_type',
            'document_number',
            'code',
            'emergency_contact_name',
            'emergency_contact_phone',
            'hire_date',
            'is_active',
        ]);
    }

    private function extractCoordinatorProfileData(array $data): array
    {
        return Arr::only($data, [
            'company_id',
            'document_type',
            'document_number',
            'code',
            'is_active',
        ]);
    }
}
