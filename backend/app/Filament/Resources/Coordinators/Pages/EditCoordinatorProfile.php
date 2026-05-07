<?php

namespace App\Filament\Resources\Coordinators\Pages;

use App\Filament\Resources\Coordinators\CoordinatorProfileResource;
use App\Models\CoordinatorProfile;
use App\Services\OperationalUserManager;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditCoordinatorProfile extends EditRecord
{
    protected static string $resource = CoordinatorProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var CoordinatorProfile $record */
        $record = $this->getRecord();

        return array_merge($data, [
            'name' => $record->user?->name,
            'email' => $record->user?->email,
            'username' => $record->user?->username,
            'phone' => $record->user?->phone,
            'password' => null,
        ]);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var CoordinatorProfile $record */
        return app(OperationalUserManager::class)->updateCoordinator($record, $data);
    }
}
