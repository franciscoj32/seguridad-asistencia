<?php

namespace App\Filament\Resources\Sites\Schemas;

use App\Filament\Support\FilamentCompany;
use App\Models\Site;
use App\Models\Zone;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SiteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Estructura de sede')
                    ->description('Define la sede o subsede operativa dentro de la empresa.')
                    ->schema([
                        Select::make('company_id')
                            ->label('Empresa')
                            ->options(fn (): array => FilamentCompany::companyOptions())
                            ->default(fn (): ?int => FilamentCompany::defaultCompanyId())
                            ->visible(fn (): bool => FilamentCompany::canSelectAnyCompany())
                            ->required()
                            ->searchable()
                            ->live(),
                        TextInput::make('code')
                            ->label('Codigo')
                            ->required()
                            ->maxLength(50),
                        TextInput::make('name')
                            ->label('Nombre de sede')
                            ->required()
                            ->maxLength(255),
                        Select::make('type')
                            ->label('Tipo')
                            ->options([
                                'base' => 'Base',
                                'campus' => 'Campus',
                                'clinic' => 'Clinica',
                                'branch' => 'Sucursal',
                                'facility' => 'Instalacion',
                                'subsite' => 'Subsede',
                                'legacy_placeholder' => 'Placeholder legacy',
                            ])
                            ->native(false)
                            ->required(),
                        Select::make('parent_site_id')
                            ->label('Sede padre')
                            ->options(fn ($get): array => FilamentCompany::scopedOptions(
                                Site::class,
                                'name',
                                $get('company_id') ?: FilamentCompany::defaultCompanyId(),
                            ))
                            ->searchable(),
                        Select::make('zone_id')
                            ->label('Zona')
                            ->options(fn ($get): array => FilamentCompany::scopedOptions(
                                Zone::class,
                                'name',
                                $get('company_id') ?: FilamentCompany::defaultCompanyId(),
                            ))
                            ->searchable(),
                    ])
                    ->columns(2),
                Section::make('Ubicacion y contacto')
                    ->schema([
                        TextInput::make('address')
                            ->label('Direccion')
                            ->columnSpanFull(),
                        TextInput::make('latitude')
                            ->label('Latitud')
                            ->numeric()
                            ->step('0.0000001'),
                        TextInput::make('longitude')
                            ->label('Longitud')
                            ->numeric()
                            ->step('0.0000001'),
                        TextInput::make('contact_name')
                            ->label('Contacto'),
                        TextInput::make('contact_phone')
                            ->label('Telefono de contacto')
                            ->tel()
                            ->maxLength(30),
                        Toggle::make('is_active')
                            ->label('Activa')
                            ->default(true)
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }
}
