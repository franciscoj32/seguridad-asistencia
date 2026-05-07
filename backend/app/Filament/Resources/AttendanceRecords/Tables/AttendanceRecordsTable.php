<?php

namespace App\Filament\Resources\AttendanceRecords\Tables;

use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AttendanceRecordsTable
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
                TextColumn::make('shift.name')
                    ->label('Turno')
                    ->searchable()
                    ->toggleable(),
                BadgeColumn::make('type')
                    ->label('Tipo')
                    ->colors([
                        'success' => 'check_in',
                        'warning' => 'check_out',
                    ]),
                TextColumn::make('marked_at')
                    ->label('Marcado')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('latitude')
                    ->label('Lat.')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('longitude')
                    ->label('Lng.')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('distance_meters')
                    ->label('Distancia')
                    ->suffix(' m')
                    ->numeric()
                    ->sortable(),
                BadgeColumn::make('status')
                    ->label('Estado')
                    ->colors([
                        'success' => 'valid',
                        'danger' => ['out_of_range', 'rejected'],
                        'warning' => 'observed',
                        'info' => 'manual',
                    ]),
                BadgeColumn::make('source')
                    ->label('Origen')
                    ->colors([
                        'success' => 'mobile_app',
                        'info' => 'coordinator_panel',
                    ]),
                TextColumn::make('markedBy.name')
                    ->label('Marcado por')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('device.device_name')
                    ->label('Dispositivo')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('ip_address')
                    ->label('IP')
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
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'valid' => 'Valida',
                        'out_of_range' => 'Fuera de zona',
                        'manual' => 'Manual',
                        'observed' => 'Observada',
                        'rejected' => 'Rechazada',
                    ]),
                SelectFilter::make('source')
                    ->label('Origen')
                    ->options([
                        'mobile_app' => 'App movil',
                        'coordinator_panel' => 'Panel coordinador',
                    ]),
                SelectFilter::make('work_point_id')
                    ->label('Punto')
                    ->relationship('workPoint', 'name')
                    ->searchable(),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
