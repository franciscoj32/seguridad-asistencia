<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $record */
        $record = $this->getRecord();

        return array_merge($data, [
            'role_name' => $record->roles->first()?->name,
            'password' => null,
        ]);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $role = $data['role_name'];
            unset($data['role_name']);

            if (blank($data['password'] ?? null)) {
                unset($data['password']);
            }

            /** @var User $record */
            $record->update($data);
            $record->syncRoles([$role]);

            return $record;
        });
    }
}
