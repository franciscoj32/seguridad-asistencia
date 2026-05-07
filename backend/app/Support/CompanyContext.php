<?php

namespace App\Support;

class CompanyContext
{
    /**
     * @param  array<int>  $companyIds
     */
    public function __construct(
        private readonly bool $global,
        private readonly array $companyIds = [],
        private readonly ?int $selectedCompanyId = null,
    ) {
    }

    public static function global(?int $selectedCompanyId = null): self
    {
        return new self(true, [], $selectedCompanyId);
    }

    /**
     * @param  array<int>  $companyIds
     */
    public static function restricted(array $companyIds, ?int $selectedCompanyId = null): self
    {
        $companyIds = collect($companyIds)
            ->filter(fn ($companyId) => $companyId !== null)
            ->map(fn ($companyId) => (int) $companyId)
            ->unique()
            ->values()
            ->all();

        return new self(false, $companyIds, $selectedCompanyId);
    }

    public function isGlobal(): bool
    {
        return $this->global;
    }

    /**
     * @return array<int>
     */
    public function companyIds(): array
    {
        return $this->companyIds;
    }

    public function selectedCompanyId(): ?int
    {
        return $this->selectedCompanyId;
    }

    public function hasSelectedCompany(): bool
    {
        return $this->selectedCompanyId !== null;
    }

    public function canAccessCompanyId(int $companyId): bool
    {
        return $this->global || in_array($companyId, $this->companyIds, true);
    }
}
