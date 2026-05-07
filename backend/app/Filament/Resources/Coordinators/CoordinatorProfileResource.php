<?php

namespace App\Filament\Resources\Coordinators;

use App\Filament\Resources\Coordinators\Pages\CreateCoordinatorProfile;
use App\Filament\Resources\Coordinators\Pages\EditCoordinatorProfile;
use App\Filament\Resources\Coordinators\Pages\ListCoordinatorProfiles;
use App\Filament\Resources\Coordinators\Schemas\CoordinatorProfileForm;
use App\Filament\Resources\Coordinators\Tables\CoordinatorProfilesTable;
use App\Filament\Resources\Support\CompanyAwareResource;
use App\Models\CoordinatorProfile;
use App\Services\CurrentCompanyContextResolver;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CoordinatorProfileResource extends CompanyAwareResource
{
    protected static ?string $model = CoordinatorProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;
    protected static ?string $navigationLabel = 'Coordinadores';
    protected static ?string $modelLabel = 'coordinador';
    protected static ?string $pluralModelLabel = 'coordinadores';
    protected static string|\UnitEnum|null $navigationGroup = 'Operacion';
    protected static ?int $navigationSort = 20;
    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return CoordinatorProfileForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CoordinatorProfilesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCoordinatorProfiles::route('/'),
            'create' => CreateCoordinatorProfile::route('/create'),
            'edit' => EditCoordinatorProfile::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['user.roles', 'company']);
        $user = auth()->user();

        if ($user?->hasAnyRole(['coordinator', 'coordinador_zonal', 'coordinador_campo'])) {
            $context = app(CurrentCompanyContextResolver::class)->resolveFor($user);

            return $query->withinCompanyContext($context)->whereKey($user->coordinatorProfile?->id);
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
        $user = auth()->user();

        if ($user?->hasAnyRole(['coordinator', 'coordinador_zonal', 'coordinador_campo'])) {
            return (int) $record->id === (int) $user->coordinatorProfile?->id;
        }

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
