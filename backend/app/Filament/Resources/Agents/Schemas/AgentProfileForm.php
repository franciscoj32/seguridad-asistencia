<?php

namespace App\Filament\Resources\Agents\Schemas;

use App\Filament\Support\FilamentCompany;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AgentProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identidad del agente')
                    ->description('Registro operativo del agente. No administra el panel.')
                    ->schema([
                        Select::make('company_id')
                            ->label('Empresa')
                            ->options(fn (): array => FilamentCompany::companyOptions())
                            ->default(fn (): ?int => FilamentCompany::defaultCompanyId())
                            ->visible(fn (): bool => FilamentCompany::canSelectAnyCompany())
                            ->required()
                            ->searchable(),
                        TextInput::make('code')
                            ->label('Codigo interno')
                            ->required()
                            ->maxLength(50),
                        TextInput::make('name')
                            ->label('Nombre completo')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('document_type')
                            ->label('Tipo de documento')
                            ->maxLength(30),
                        TextInput::make('document_number')
                            ->label('Numero de documento')
                            ->maxLength(50),
                        TextInput::make('username')
                            ->label('Usuario')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Correo')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label('Telefono')
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('password')
                            ->label('Contrasena')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state)),
                        DatePicker::make('hire_date')
                            ->label('Fecha de ingreso'),
                        TextInput::make('emergency_contact_name')
                            ->label('Contacto de emergencia')
                            ->maxLength(255),
                        TextInput::make('emergency_contact_phone')
                            ->label('Telefono de emergencia')
                            ->tel()
                            ->maxLength(30),
                        Toggle::make('is_active')
                            ->label('Activo')
                            ->default(true)
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }
}
