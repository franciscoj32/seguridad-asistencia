<?php

namespace App\Filament\Resources\Agents;

use App\Filament\Resources\Agents\Pages\CreateAgentProfile;
use App\Filament\Resources\Agents\Pages\EditAgentProfile;
use App\Filament\Resources\Agents\Pages\ListAgentProfiles;
use App\Filament\Resources\Agents\Schemas\AgentProfileForm;
use App\Filament\Resources\Agents\Tables\AgentProfilesTable;
use App\Filament\Resources\Support\CompanyAwareResource;
use App\Models\AgentProfile;
use App\Services\CurrentCompanyContextResolver;
use App\Services\CoordinatorScopeResolver;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AgentProfileResource extends CompanyAwareResource
{
    protected static ?string $model = AgentProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;
    protected static ?string $navigationLabel = 'Agentes';
    protected static ?string $modelLabel = 'agente';
    protected static ?string $pluralModelLabel = 'agentes';
    protected static string|\UnitEnum|null $navigationGroup = 'Operacion';
    protected static ?int $navigationSort = 10;
    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return AgentProfileForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AgentProfilesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAgentProfiles::route('/'),
            'create' => CreateAgentProfile::route('/create'),
            'edit' => EditAgentProfile::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['user.roles', 'company']);
        $user = auth()->user();

        if ($user?->hasAnyRole(['coordinator', 'coordinador_zonal', 'coordinador_campo'])) {
            $context = app(CurrentCompanyContextResolver::class)->resolveFor($user);
            $agentIds = app(CoordinatorScopeResolver::class)->visibleAgentUserIdsFor($user);

            return $query
                ->withinCompanyContext($context)
                ->whereIn('user_id', $agentIds->all() ?: [0]);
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
