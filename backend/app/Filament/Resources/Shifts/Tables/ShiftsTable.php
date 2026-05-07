<?php

namespace App\Filament\Resources\Shifts\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ShiftsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.name')
                    ->label('Empresa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Turno')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label('Inicio')
                    ->time()
                    ->sortable(),
                TextColumn::make('end_time')
                    ->label('Fin')
                    ->time()
                    ->sortable(),
                TextColumn::make('tolerance_minutes')
                    ->label('Tolerancia')
                    ->suffix(' min')
                    ->numeric()
                    ->sortable(),
                BadgeColumn::make('crosses_midnight')
                    ->label('Cruza medianoche')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Si' : 'No')
                    ->colors([
                        'warning' => true,
                        'gray' => false,
                    ]),
                BadgeColumn::make('is_active')
                    ->label('Estado')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'Inactivo')
                    ->colors([
                        'success' => true,
                        'gray' => false,
                    ]),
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
                SelectFilter::make('company_id')
                    ->label('Empresa')
                    ->relationship('company', 'name')
                    ->searchable(),
                TernaryFilter::make('is_active')
                    ->label('Solo activos'),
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
