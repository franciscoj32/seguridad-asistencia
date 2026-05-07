<?php

namespace App\Filament\Resources\Shifts\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ShiftForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('company_id')
                    ->relationship('company', 'name')
                    ->label('Empresa')
                    ->searchable(),
                TextInput::make('name')
                    ->label('Turno')
                    ->required()
                    ->maxLength(255),
                TimePicker::make('start_time')
                    ->label('Hora de inicio')
                    ->required(),
                TimePicker::make('end_time')
                    ->label('Hora de fin')
                    ->required(),
                TextInput::make('tolerance_minutes')
                    ->label('Tolerancia (min)')
                    ->required()
                    ->numeric()
                    ->default(0),
                Toggle::make('crosses_midnight')
                    ->label('Cruza medianoche')
                    ->required(),
                Toggle::make('is_active')
                    ->label('Activo')
                    ->required()
                    ->default(true),
            ]);
    }
}
