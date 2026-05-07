<?php

namespace App\Filament\Resources\SupervisionVisits;

use App\Filament\Resources\SupervisionVisits\Pages\CreateSupervisionVisit;
use App\Filament\Resources\SupervisionVisits\Pages\EditSupervisionVisit;
use App\Filament\Resources\SupervisionVisits\Pages\ListSupervisionVisits;
use App\Filament\Resources\SupervisionVisits\Schemas\SupervisionVisitForm;
use App\Filament\Resources\SupervisionVisits\Tables\SupervisionVisitsTable;
use App\Filament\Resources\Support\CompanyAwareResource;
use App\Models\SupervisionVisit;
use App\Services\CoordinatorScopeResolver;
use App\Services\CurrentCompanyContextResolver;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SupervisionVisitResource extends CompanyAwareResource
{
    protected static ?string $model = SupervisionVisit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;
    protected static ?string $navigationLabel = 'Supervisiones';
    protected static ?string $modelLabel = 'supervision';
    protected static ?string $pluralModelLabel = 'supervisiones';
    protected static string|\UnitEnum|null $navigationGroup = 'Supervision';
    protected static ?int $navigationSort = 10;
    protected static ?string $recordTitleAttribute = 'visited_at';

    public static function form(Schema $schema): Schema
    {
        return SupervisionVisitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SupervisionVisitsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSupervisionVisits::route('/'),
            'create' => CreateSupervisionVisit::route('/create'),
            'edit' => EditSupervisionVisit::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'company',
            'coordinator.user',
            'coordinatorScopeAssignment',
            'site',
            'post',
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
                ->where('coordinator_id', $user->coordinatorProfile?->id)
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
            return (int) $record->coordinator_id === (int) $user->coordinatorProfile?->id;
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
