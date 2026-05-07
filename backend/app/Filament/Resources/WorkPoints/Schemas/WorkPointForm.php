<?php

namespace App\Filament\Resources\WorkPoints\Schemas;

use App\Filament\Support\FilamentCompany;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class WorkPointForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Compatibilidad legacy')
                    ->description('Modelo legacy en transicion. Los nuevos flujos operativos deben usar Sedes y Puestos.')
                    ->schema([]),
                Select::make('company_id')
                    ->label('Empresa')
                    ->options(fn (): array => FilamentCompany::companyOptions())
                    ->default(fn (): ?int => FilamentCompany::defaultCompanyId())
                    ->visible(fn (): bool => FilamentCompany::canSelectAnyCompany())
                    ->searchable()
                    ->required(),
                TextInput::make('name')
                    ->label('Punto de trabajo')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->label('Tipo')
                    ->options([
                        'hospital' => 'Hospital',
                        'building' => 'Edificio',
                        'condominium' => 'Condominio',
                        'office' => 'Oficina',
                        'other' => 'Otro',
                    ])
                    ->native(false)
                    ->required(),
                TextInput::make('address')
                    ->label('Direccion')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('latitude')
                    ->label('Latitud')
                    ->required()
                    ->numeric()
                    ->step('0.0000001'),
                TextInput::make('longitude')
                    ->label('Longitud')
                    ->required()
                    ->numeric()
                    ->step('0.0000001'),
                TextInput::make('allowed_radius_meters')
                    ->label('Radio permitido (m)')
                    ->required()
                    ->numeric()
                    ->minValue(1),
                Toggle::make('is_active')
                    ->label('Activo')
                    ->required()
                    ->default(true),
            ]);
    }
}
