<?php

namespace App\Filament\Resources\AttendanceRecords\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class AttendanceRecordForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('agent_id')
                    ->relationship('agent', 'name')
                    ->required(),
                Select::make('work_point_id')
                    ->relationship('workPoint', 'name')
                    ->required(),
                Select::make('shift_id')
                    ->relationship('shift', 'name'),
                TextInput::make('type')
                    ->required(),
                DateTimePicker::make('marked_at')
                    ->required(),
                TextInput::make('latitude')
                    ->required()
                    ->numeric(),
                TextInput::make('longitude')
                    ->required()
                    ->numeric(),
                TextInput::make('distance_meters')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('status')
                    ->required(),
                TextInput::make('source')
                    ->required(),
                TextInput::make('marked_by_user_id')
                    ->numeric(),
                Textarea::make('reason')
                    ->columnSpanFull(),
                Select::make('device_id')
                    ->relationship('device', 'id'),
                TextInput::make('ip_address'),
                Textarea::make('user_agent')
                    ->columnSpanFull(),
            ]);
    }
}
