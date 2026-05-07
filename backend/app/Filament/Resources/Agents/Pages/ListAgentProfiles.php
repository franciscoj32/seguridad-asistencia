<?php

namespace App\Filament\Resources\Agents\Pages;

use App\Filament\Resources\Agents\AgentProfileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAgentProfiles extends ListRecords
{
    protected static string $resource = AgentProfileResource::class;

    public function getSubheading(): ?string
    {
        return 'Personal operativo que registra asistencia y alimenta el flujo de campo.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Registrar agente'),
        ];
    }
}
