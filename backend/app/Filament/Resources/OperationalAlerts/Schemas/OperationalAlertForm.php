<?php

namespace App\Filament\Resources\OperationalAlerts\Schemas;

use App\Models\OperationalAlert;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OperationalAlertForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Alerta operativa')
                    ->schema([
                        TextInput::make('title')
                            ->label('Titulo')
                            ->disabled(),
                        Textarea::make('message')
                            ->label('Mensaje')
                            ->disabled()
                            ->rows(3),
                        Select::make('type')
                            ->label('Tipo')
                            ->options(OperationalAlert::typeOptions())
                            ->disabled(),
                        Select::make('severity')
                            ->label('Severidad')
                            ->options(OperationalAlert::severityOptions())
                            ->disabled(),
                        Select::make('status')
                            ->label('Estado')
                            ->options(OperationalAlert::statusOptions())
                            ->disabled(),
                        DateTimePicker::make('triggered_at')
                            ->label('Disparada en')
                            ->disabled(),
                    ])
                    ->columns(2),
                Section::make('Trazabilidad')
                    ->schema([
                        TextInput::make('source_type')
                            ->label('Origen')
                            ->disabled(),
                        TextInput::make('source_id')
                            ->label('Origen ID')
                            ->disabled(),
                        DateTimePicker::make('acknowledged_at')
                            ->label('Reconocida en')
                            ->disabled(),
                        DateTimePicker::make('resolved_at')
                            ->label('Resuelta en')
                            ->disabled(),
                        Textarea::make('metadata_json')
                            ->label('Metadata JSON')
                            ->formatStateUsing(fn ($state): string => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '' : (string) ($state ?? ''))
                            ->disabled()
                            ->rows(8)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
