<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Support\CompanyContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToCompany
{
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function scopeForCompany(Builder $query, int|Company $company): Builder
    {
        $companyId = $company instanceof Company ? $company->id : $company;

        return $query->where($query->qualifyColumn('company_id'), $companyId);
    }

    public function scopeForCompanies(Builder $query, iterable $companyIds): Builder
    {
        $companyIds = collect($companyIds)
            ->filter(fn ($companyId) => $companyId !== null)
            ->map(fn ($companyId) => (int) $companyId)
            ->unique()
            ->values()
            ->all();

        if ($companyIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($query->qualifyColumn('company_id'), $companyIds);
    }

    public function scopeWithinCompanyContext(Builder $query, CompanyContext $context): Builder
    {
        if ($context->isGlobal() && ! $context->hasSelectedCompany()) {
            return $query;
        }

        if ($context->hasSelectedCompany()) {
            return $query->forCompany($context->selectedCompanyId());
        }

        return $query->forCompanies($context->companyIds());
    }
}
