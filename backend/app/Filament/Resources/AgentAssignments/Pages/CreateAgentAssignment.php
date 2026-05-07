<?php

namespace App\Filament\Resources\AgentAssignments\Pages;

use App\Filament\Resources\AgentAssignments\AgentAssignmentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAgentAssignment extends CreateRecord
{
    protected static string $resource = AgentAssignmentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        $data['created_by_user_id'] = $user?->id;

        if ($user?->hasRole('coordinator')) {
            $data['coordinator_id'] = $user->id;
        }

        return $data;
    }
}
