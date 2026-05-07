<?php

namespace App\Filament\Resources\AgentAssignments;

use App\Filament\Resources\AgentAssignments\Pages\CreateAgentAssignment;
use App\Filament\Resources\AgentAssignments\Pages\EditAgentAssignment;
use App\Filament\Resources\AgentAssignments\Pages\ListAgentAssignments;
use App\Filament\Resources\AgentAssignments\Schemas\AgentAssignmentForm;
use App\Filament\Resources\AgentAssignments\Tables\AgentAssignmentsTable;
use App\Models\AgentAssignment;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AgentAssignmentResource extends Resource
{
    protected static ?string $model = AgentAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;
    protected static ?string $navigationLabel = 'Asignaciones';
    protected static ?string $modelLabel = 'asignacion';
    protected static ?string $pluralModelLabel = 'asignaciones';
    protected static string|\UnitEnum|null $navigationGroup = 'Cobertura';
    protected static ?int $navigationSort = 40;

    public static function form(Schema $schema): Schema
    {
        return AgentAssignmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AgentAssignmentsTable::configure($table);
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
            'index' => ListAgentAssignments::route('/'),
            'create' => CreateAgentAssignment::route('/create'),
            'edit' => EditAgentAssignment::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['agent.roles', 'workPoint.company', 'coordinator', 'shift']);
        $user = auth()->user();

        if ($user?->hasRole('coordinator')) {
            $query->where('coordinator_id', $user->id);
        }

        return $query;
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole(['admin', 'coordinator']) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasAnyRole(['admin', 'coordinator']) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();

        if (! $user?->hasAnyRole(['admin', 'coordinator'])) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        return (int) $record->coordinator_id === (int) $user->id;
    }

    public static function canDelete(Model $record): bool
    {
        return self::canEdit($record);
    }
}
