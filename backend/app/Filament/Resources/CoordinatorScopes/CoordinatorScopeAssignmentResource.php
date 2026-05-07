<?php

namespace App\Filament\Resources\CoordinatorScopes;

use App\Filament\Resources\CoordinatorScopes\Pages\CreateCoordinatorScopeAssignment;
use App\Filament\Resources\CoordinatorScopes\Pages\EditCoordinatorScopeAssignment;
use App\Filament\Resources\CoordinatorScopes\Pages\ListCoordinatorScopeAssignments;
use App\Filament\Resources\CoordinatorScopes\Schemas\CoordinatorScopeAssignmentForm;
use App\Filament\Resources\CoordinatorScopes\Tables\CoordinatorScopeAssignmentsTable;
use App\Filament\Resources\Support\CompanyAwareResource;
use App\Models\CoordinatorScopeAssignment;
use App\Services\CurrentCompanyContextResolver;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CoordinatorScopeAssignmentResource extends CompanyAwareResource
{
    protected static ?string $model = CoordinatorScopeAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;
    protected static ?string $navigationLabel = 'Cobertura de coordinadores';
    protected static ?string $modelLabel = 'cobertura de coordinador';
    protected static ?string $pluralModelLabel = 'cobertura de coordinadores';
    protected static string|\UnitEnum|null $navigationGroup = 'Cobertura';
    protected static ?int $navigationSort = 30;
    protected static ?string $recordTitleAttribute = 'scope_type';

    public static function form(Schema $schema): Schema
    {
        return CoordinatorScopeAssignmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CoordinatorScopeAssignmentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCoordinatorScopeAssignments::route('/'),
            'create' => CreateCoordinatorScopeAssignment::route('/create'),
            'edit' => EditCoordinatorScopeAssignment::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'company',
            'coordinator.user',
            'zone',
            'site',
            'post.site',
            'createdByUser',
        ]);

        $user = auth()->user();

        if ($user?->hasAnyRole(['coordinator', 'coordinador_zonal', 'coordinador_campo'])) {
            $context = app(CurrentCompanyContextResolver::class)->resolveFor($user);

            return $query
                ->withinCompanyContext($context)
                ->where('coordinator_id', $user->coordinatorProfile?->id);
        }

        return $query;
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole([
            'super_admin',
            'admin',
            'admin_empresa',
            'jefe_operaciones',
            'coordinator',
            'coordinador_zonal',
            'coordinador_campo',
        ]) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasAnyRole([
            'super_admin',
            'admin',
            'admin_empresa',
            'jefe_operaciones',
        ]) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return self::canCreate();
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->hasAnyRole([
            'super_admin',
            'admin',
            'admin_empresa',
        ]) ?? false;
    }
}
