<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Filament\Support\FilamentCompany;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.name')
                    ->label('Empresa')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: ! FilamentCompany::canSelectAnyCompany()),
                TextColumn::make('site.name')
                    ->label('Sede')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('code')
                    ->label('Codigo')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Puesto')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge(),
                TextColumn::make('zone.name')
                    ->label('Zona')
                    ->toggleable(),
                TextColumn::make('serviceContract.name')
                    ->label('Servicio')
                    ->toggleable(),
                TextColumn::make('allowed_radius_meters')
                    ->label('Radio')
                    ->suffix(' m')
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'Inactivo')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('company_id')
                    ->label('Empresa')
                    ->options(fn (): array => FilamentCompany::companyOptions())
                    ->visible(fn (): bool => FilamentCompany::shouldShowCompanyFilter()),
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
