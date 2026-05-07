<?php

namespace App\Filament\Resources\Support;

use App\Filament\Support\FilamentCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Resource;

abstract class CompanyAwareResource extends Resource
{
    public static function getEloquentQuery(): Builder
    {
        return FilamentCompany::applyContext(parent::getEloquentQuery());
    }

    public static function canViewAny(): bool
    {
        return FilamentCompany::canManageStructure();
    }

    public static function canCreate(): bool
    {
        return FilamentCompany::canManageStructure();
    }

    public static function canEdit(Model $record): bool
    {
        return FilamentCompany::canManageStructure();
    }

    public static function canDelete(Model $record): bool
    {
        return FilamentCompany::canManageStructure();
    }
}
