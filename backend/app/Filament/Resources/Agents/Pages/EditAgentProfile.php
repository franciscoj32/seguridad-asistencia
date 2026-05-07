<?php

namespace App\Filament\Resources\Agents\Pages;

use App\Filament\Resources\Agents\AgentProfileResource;
use App\Models\AgentProfile;
use App\Services\OperationalUserManager;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditAgentProfile extends EditRecord
{
    protected static string $resource = AgentProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var AgentProfile $record */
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
        /** @var AgentProfile $record */
        return app(OperationalUserManager::class)->updateAgent($record, $data);
    }
}
