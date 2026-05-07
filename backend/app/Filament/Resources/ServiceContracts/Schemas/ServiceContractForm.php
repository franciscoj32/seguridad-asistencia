<?php

namespace App\Filament\Resources\ServiceContracts\Schemas;

use App\Filament\Support\FilamentCompany;
use App\Models\Site;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ServiceContractForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Servicio contratado')
                    ->description('Representa el alcance contractual asociado a una empresa o sede.')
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
                            ->searchable(),
                        TextInput::make('name')
                            ->label('Nombre del servicio')
                            ->required()
                            ->maxLength(255),
                        Select::make('status')
                            ->label('Estado')
                            ->options([
                                'draft' => 'Borrador',
                                'active' => 'Activo',
                                'suspended' => 'Suspendido',
                                'closed' => 'Cerrado',
                            ])
                            ->native(false)
                            ->default('active')
                            ->required(),
                        DateTimePicker::make('starts_at')
                            ->label('Inicio')
                            ->required(),
                        DateTimePicker::make('ends_at')
                            ->label('Fin'),
                        Textarea::make('description')
                            ->label('Descripcion')
                            ->rows(4)
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->label('Notas')
                            ->rows(4)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
