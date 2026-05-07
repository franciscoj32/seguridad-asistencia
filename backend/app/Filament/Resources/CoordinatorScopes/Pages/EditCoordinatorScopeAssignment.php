<?php

namespace App\Filament\Resources\CoordinatorScopes\Pages;

use App\Filament\Resources\CoordinatorScopes\CoordinatorScopeAssignmentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCoordinatorScopeAssignment extends EditRecord
{
    protected static string $resource = CoordinatorScopeAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
