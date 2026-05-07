<?php

namespace App\Filament\Support;

use App\Models\Company;
use App\Services\CurrentCompanyContextResolver;
use App\Support\CompanyContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FilamentCompany
{
    public static function context(): CompanyContext
    {
        /** @var CurrentCompanyContextResolver $resolver */
        $resolver = app(CurrentCompanyContextResolver::class);

        return $resolver->resolveFor(auth()->user());
    }

    public static function canManageStructure(): bool
    {
        return auth()->user()?->hasAnyRole([
            'super_admin',
            'admin',
            'admin_empresa',
        ]) ?? false;
    }

    public static function canSelectAnyCompany(): bool
    {
        return self::context()->isGlobal();
    }

    public static function shouldShowCompanyFilter(): bool
    {
        return self::canSelectAnyCompany();
    }

    public static function defaultCompanyId(): ?int
    {
        $context = self::context();

        if ($context->hasSelectedCompany()) {
            return $context->selectedCompanyId();
        }

        $companyIds = $context->companyIds();

        return count($companyIds) === 1 ? $companyIds[0] : null;
    }

    public static function companyOptions(): array
    {
        $query = Company::query()->where('is_active', true)->orderBy('name');
        $context = self::context();

        if (! $context->isGlobal()) {
            $query->whereIn('id', $context->companyIds());
        }

        return $query->pluck('name', 'id')->all();
    }

    public static function applyContext(Builder $query): Builder
    {
        $model = $query->getModel();

        if (method_exists($model, 'scopeWithinCompanyContext')) {
            /** @var Builder $query */
            $query = $query->withinCompanyContext(self::context());
        }

        return $query;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public static function scopedOptions(
        string $modelClass,
        string $labelColumn = 'name',
        ?int $companyId = null,
        ?callable $modifyQueryUsing = null,
    ): array {
        /** @var Builder $query */
        $query = $modelClass::query();

        if ($companyId !== null && method_exists($query->getModel(), 'scopeForCompany')) {
            $query->forCompany($companyId);
        } else {
            $query = self::applyContext($query);
        }

        if ($modifyQueryUsing) {
            $modifyQueryUsing($query);
        }

        return $query->orderBy($labelColumn)->pluck($labelColumn, 'id')->all();
    }
}
