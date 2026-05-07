<?php

namespace App\Filament\Resources\OperationalAlerts;

use App\Filament\Resources\OperationalAlerts\Pages\EditOperationalAlert;
use App\Filament\Resources\OperationalAlerts\Pages\ListOperationalAlerts;
use App\Filament\Resources\OperationalAlerts\Schemas\OperationalAlertForm;
use App\Filament\Resources\OperationalAlerts\Tables\OperationalAlertsTable;
use App\Filament\Resources\Support\CompanyAwareResource;
use App\Models\OperationalAlert;
use App\Services\CoordinatorScopeResolver;
use App\Services\CurrentCompanyContextResolver;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OperationalAlertResource extends CompanyAwareResource
{
    protected static ?string $model = OperationalAlert::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;
    protected static ?string $navigationLabel = 'Alertas operativas';
    protected static ?string $modelLabel = 'alerta operativa';
    protected static ?string $pluralModelLabel = 'alertas operativas';
    protected static string|\UnitEnum|null $navigationGroup = 'Alertas';
    protected static ?int $navigationSort = 10;
    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return OperationalAlertForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OperationalAlertsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOperationalAlerts::route('/'),
            'edit' => EditOperationalAlert::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'company',
            'site',
            'post',
            'agent',
            'coordinator.user',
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
        return false;
    }

    public static function canEdit(Model $record): bool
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

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
