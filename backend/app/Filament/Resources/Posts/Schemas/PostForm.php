<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Filament\Support\FilamentCompany;
use App\Models\ServiceContract;
use App\Models\Site;
use App\Models\Zone;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Puesto operativo')
                    ->description('Representa el punto operativo real de cobertura y geocerca.')
                    ->schema([
                        Select::make('company_id')
                            ->label('Empresa')
                            ->options(fn (): array => FilamentCompany::companyOptions())
                            ->default(fn (): ?int => FilamentCompany::defaultCompanyId())
                            ->visible(fn (): bool => FilamentCompany::canSelectAnyCompany())
                            ->required()
                            ->searchable()
                            ->live(),
                        Select::make('site_id')
                            ->label('Sede')
                            ->options(fn ($get): array => FilamentCompany::scopedOptions(
                                Site::class,
                                'name',
                                $get('company_id') ?: FilamentCompany::defaultCompanyId(),
                            ))
                            ->required()
                            ->searchable(),
                        Select::make('zone_id')
                            ->label('Zona')
                            ->options(fn ($get): array => FilamentCompany::scopedOptions(
                                Zone::class,
                                'name',
                                $get('company_id') ?: FilamentCompany::defaultCompanyId(),
                            ))
                            ->searchable(),
                        Select::make('service_contract_id')
                            ->label('Servicio contratado')
                            ->options(fn ($get): array => FilamentCompany::scopedOptions(
                                ServiceContract::class,
                                'name',
                                $get('company_id') ?: FilamentCompany::defaultCompanyId(),
                            ))
                            ->searchable(),
                        TextInput::make('code')
                            ->label('Codigo')
                            ->required()
                            ->maxLength(50),
                        TextInput::make('name')
                            ->label('Nombre del puesto')
                            ->required()
                            ->maxLength(255),
                        Select::make('type')
                            ->label('Tipo')
                            ->options([
                                'gate' => 'Acceso / porteria',
                                'tower' => 'Torre',
                                'emergency' => 'Emergencia',
                                'warehouse' => 'Almacen',
                                'office' => 'Oficina',
                                'other' => 'Otro',
                            ])
                            ->native(false)
                            ->required(),
                    ])
                    ->columns(2),
                Section::make('Georreferencia')
                    ->schema([
                        TextInput::make('address')
                            ->label('Direccion')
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
                            ->default(true)
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }
}
