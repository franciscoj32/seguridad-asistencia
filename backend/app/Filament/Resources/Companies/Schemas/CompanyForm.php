<?php

namespace App\Filament\Resources\Companies\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Empresa / cliente')
                    ->required()
                    ->maxLength(255),
                TextInput::make('document_type')
                    ->label('Tipo de documento')
                    ->maxLength(20),
                TextInput::make('document_number'),
                TextInput::make('contact_name')
                    ->label('Contacto principal'),
                TextInput::make('contact_phone')
                    ->label('Telefono de contacto')
                    ->tel(),
                TextInput::make('contact_email')
                    ->label('Correo de contacto')
                    ->email(),
                TextInput::make('address')
                    ->label('Direccion')
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Activo')
                    ->required()
                    ->default(true),
            ]);
    }
}
