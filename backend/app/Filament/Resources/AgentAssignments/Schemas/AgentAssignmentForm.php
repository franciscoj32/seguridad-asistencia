<?php

namespace App\Filament\Resources\AgentAssignments\Schemas;

use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AgentAssignmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('agent_id')
                    ->relationship(
                        name: 'agent',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query) => $query->role('agent'),
                    )
                    ->label('Agente')
                    ->searchable()
                    ->required(),
                Select::make('work_point_id')
                    ->relationship('workPoint', 'name')
                    ->label('Punto de trabajo')
                    ->searchable()
                    ->required(),
                Select::make('coordinator_id')
                    ->relationship(
                        name: 'coordinator',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query) => $query->role('coordinator'),
                    )
                    ->label('Coordinador')
                    ->searchable()
                    ->visible(fn (): bool => auth()->user()?->hasRole('admin') ?? false),
                Select::make('shift_id')
                    ->relationship('shift', 'name')
                    ->label('Turno')
                    ->searchable(),
                DateTimePicker::make('assigned_from')
                    ->label('Asignado desde')
                    ->required(),
                DateTimePicker::make('assigned_until')
                    ->label('Asignado hasta'),
                Toggle::make('is_active')
                    ->label('Activo')
                    ->required()
                    ->default(true),
                Textarea::make('notes')
                    ->label('Notas')
                    ->columnSpanFull(),
            ]);
    }
}
