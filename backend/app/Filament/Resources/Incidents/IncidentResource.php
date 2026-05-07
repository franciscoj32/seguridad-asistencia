<?php

namespace App\Filament\Resources\Incidents;

use App\Filament\Resources\Incidents\Pages\CreateIncident;
use App\Filament\Resources\Incidents\Pages\EditIncident;
use App\Filament\Resources\Incidents\Pages\ListIncidents;
use App\Filament\Resources\Incidents\Schemas\IncidentForm;
use App\Filament\Resources\Incidents\Tables\IncidentsTable;
use App\Filament\Resources\Support\CompanyAwareResource;
use App\Models\Incident;
use App\Services\CoordinatorScopeResolver;
use App\Services\CurrentCompanyContextResolver;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class IncidentResource extends CompanyAwareResource
{
    protected static ?string $model = Incident::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;
    protected static ?string $navigationLabel = 'Incidencias';
    protected static ?string $modelLabel = 'incidencia';
    protected static ?string $pluralModelLabel = 'incidencias';
    protected static string|\UnitEnum|null $navigationGroup = 'Incidencias';
    protected static ?int $navigationSort = 10;
    protected static ?string $recordTitleAttribute = 'type';

    public static function form(Schema $schema): Schema
    {
        return IncidentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return IncidentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIncidents::route('/'),
            'create' => CreateIncident::route('/create'),
            'edit' => EditIncident::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'company',
            'reporter',
            'site',
            'post',
            'reviewedByUser',
        ]);

        $user = auth()->user();

        if ($user?->hasAnyRole(['coordinator', 'coordinador_zonal', 'coordinador_campo'])) {
            $resolver = app(CoordinatorScopeResolver::class);
            $siteIds = $resolver->siteIdsFor($user);
            $postIds = $resolver->postIdsFor($user);

            if ($siteIds->isEmpty() && $postIds->isEmpty()) {
                return $query->whereRaw('1 = 0');
            }

            return $query
                ->withinCompanyContext(app(CurrentCompanyContextResolver::class)->resolveFor($user))
                ->where(function (Builder $visibility) use ($siteIds, $postIds): void {
                    if ($postIds->isNotEmpty()) {
                        $visibility->whereIn('post_id', $postIds->all());
                    }

                    if ($siteIds->isNotEmpty()) {
                        $visibility->orWhere(function (Builder $siteOnly) use ($siteIds): void {
                            $siteOnly->whereNull('post_id')
                                ->whereIn('site_id', $siteIds->all());
                        });
                    }
                });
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
            'coordinator',
            'coordinador_zonal',
            'coordinador_campo',
        ]) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();

        if ($user?->hasAnyRole(['coordinator', 'coordinador_zonal', 'coordinador_campo'])) {
            return (int) $record->reporter_user_id === (int) $user->id;
        }

        return auth()->user()?->hasAnyRole([
            'super_admin',
            'admin',
            'admin_empresa',
            'jefe_operaciones',
        ]) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return self::canEdit($record);
    }
}
