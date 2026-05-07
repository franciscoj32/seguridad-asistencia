<?php

namespace App\Filament\Resources\Coordinators\Pages;

use App\Filament\Resources\Coordinators\CoordinatorProfileResource;
use App\Services\OperationalUserManager;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCoordinatorProfile extends CreateRecord
{
    protected static string $resource = CoordinatorProfileResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(OperationalUserManager::class)->createCoordinator($data);
    }
}
