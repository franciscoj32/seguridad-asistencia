<?php

namespace App\Filament\Resources\Companies\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Empresa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('document_type')
                    ->label('Doc.')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('document_number')
                    ->label('Numero')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('contact_name')
                    ->label('Contacto')
                    ->searchable(),
                TextColumn::make('contact_phone')
                    ->label('Telefono')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('contact_email')
                    ->label('Correo')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('address')
                    ->label('Direccion')
                    ->limit(50)
                    ->searchable(),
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
