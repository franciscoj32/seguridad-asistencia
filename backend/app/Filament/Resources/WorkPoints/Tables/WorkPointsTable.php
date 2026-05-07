<?php

namespace App\Filament\Resources\WorkPoints\Tables;

use App\Filament\Support\FilamentCompany;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class WorkPointsTable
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
                    ->label('Punto')
                    ->searchable()
                    ->sortable(),
                BadgeColumn::make('type')
                    ->label('Tipo')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'hospital' => 'Hospital',
                        'building' => 'Edificio',
                        'condominium' => 'Condominio',
                        'office' => 'Oficina',
                        default => 'Otro',
                    })
                    ->colors([
                        'danger' => 'hospital',
                        'info' => 'building',
                        'success' => 'condominium',
                        'warning' => 'office',
                        'gray' => 'other',
                    ]),
                TextColumn::make('address')
                    ->label('Direccion')
                    ->limit(45)
                    ->searchable(),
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
                TextColumn::make('allowed_radius_meters')
                    ->label('Radio')
                    ->suffix(' m')
                    ->numeric()
                    ->sortable(),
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
                    ->options(fn (): array => FilamentCompany::companyOptions())
                    ->searchable()
                    ->visible(fn (): bool => FilamentCompany::shouldShowCompanyFilter()),
                SelectFilter::make('type')
                    ->label('Tipo')
                    ->options([
                        'hospital' => 'Hospital',
                        'building' => 'Edificio',
                        'condominium' => 'Condominio',
                        'office' => 'Oficina',
                        'other' => 'Otro',
                    ]),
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
