<?php

namespace App\Filament\Resources\AgentAssignments\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AgentAssignmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('agent.name')
                    ->label('Agente')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('workPoint.name')
                    ->label('Punto')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('workPoint.company.name')
                    ->label('Empresa')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('coordinator.name')
                    ->label('Coordinador')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('shift.name')
                    ->label('Turno')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('assigned_from')
                    ->label('Desde')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('assigned_until')
                    ->label('Hasta')
                    ->dateTime()
                    ->sortable(),
                BadgeColumn::make('is_active')
                    ->label('Estado')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'Inactivo')
                    ->colors([
                        'success' => true,
                        'gray' => false,
                    ]),
                TextColumn::make('createdBy.name')
                    ->label('Creado por')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('work_point_id')
                    ->label('Punto')
                    ->relationship('workPoint', 'name')
                    ->searchable(),
                SelectFilter::make('shift_id')
                    ->label('Turno')
                    ->relationship('shift', 'name')
                    ->searchable(),
                TernaryFilter::make('is_active')
                    ->label('Solo activas'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
