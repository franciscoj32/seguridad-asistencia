<?php

namespace App\Filament\Resources\WorkPoints;

use App\Filament\Resources\WorkPoints\Pages\CreateWorkPoint;
use App\Filament\Resources\WorkPoints\Pages\EditWorkPoint;
use App\Filament\Resources\WorkPoints\Pages\ListWorkPoints;
use App\Filament\Resources\WorkPoints\Schemas\WorkPointForm;
use App\Filament\Resources\WorkPoints\Tables\WorkPointsTable;
use App\Filament\Support\FilamentCompany;
use App\Models\WorkPoint;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class WorkPointResource extends Resource
{
    protected static ?string $model = WorkPoint::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;
    protected static ?string $navigationLabel = 'Puntos legacy';
    protected static ?string $modelLabel = 'punto legacy';
    protected static ?string $pluralModelLabel = 'puntos legacy';
    protected static string|\UnitEnum|null $navigationGroup = 'Legacy / Compatibilidad';
    protected static ?int $navigationSort = 10;
    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return WorkPointForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WorkPointsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkPoints::route('/'),
            'create' => CreateWorkPoint::route('/create'),
            'edit' => EditWorkPoint::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('company');
        $context = FilamentCompany::context();

        if ($context->isGlobal() && ! $context->hasSelectedCompany()) {
            return $query;
        }

        if ($context->hasSelectedCompany()) {
            return $query->where('company_id', $context->selectedCompanyId());
        }

        return $query->whereIn('company_id', $context->companyIds());
    }

    public static function canViewAny(): bool
    {
        return FilamentCompany::canManageStructure();
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }
}
