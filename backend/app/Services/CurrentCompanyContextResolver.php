<?php

namespace App\Services;

use App\Models\User;
use App\Support\CompanyContext;
use Illuminate\Auth\Access\AuthorizationException;

class CurrentCompanyContextResolver
{
    public function resolveFor(?User $user, ?int $requestedCompanyId = null): CompanyContext
    {
        if (! $user) {
            return CompanyContext::restricted([]);
        }

        if ($this->isGlobalUser($user)) {
            return CompanyContext::global($requestedCompanyId);
        }

        $companyIds = $this->companyIdsForUser($user);

        if ($requestedCompanyId !== null && ! in_array($requestedCompanyId, $companyIds, true)) {
            throw new AuthorizationException('El usuario no tiene acceso a la empresa solicitada.');
        }

        return CompanyContext::restricted(
            $requestedCompanyId !== null ? [$requestedCompanyId] : $companyIds,
            $requestedCompanyId ?? (count($companyIds) === 1 ? $companyIds[0] : null),
        );
    }

    /**
     * @return array<int>
     */
    public function companyIdsForUser(User $user): array
    {
        return collect([
            $user->agentProfile?->company_id,
            $user->coordinatorProfile?->company_id,
        ])
            ->filter(fn ($companyId) => $companyId !== null)
            ->map(fn ($companyId) => (int) $companyId)
            ->unique()
            ->values()
            ->all();
    }

    public function isGlobalUser(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin']);
    }
}
