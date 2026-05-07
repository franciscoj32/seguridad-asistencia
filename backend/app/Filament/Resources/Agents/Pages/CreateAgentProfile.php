<?php

namespace App\Filament\Resources\Agents\Pages;

use App\Filament\Resources\Agents\AgentProfileResource;
use App\Services\OperationalUserManager;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAgentProfile extends CreateRecord
{
    protected static string $resource = AgentProfileResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(OperationalUserManager::class)->createAgent($data);
    }
}
