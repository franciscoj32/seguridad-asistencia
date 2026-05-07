<?php

namespace App\Filament\Resources\CoordinatorScopes\Pages;

use App\Filament\Resources\CoordinatorScopes\CoordinatorScopeAssignmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCoordinatorScopeAssignments extends ListRecords
{
    protected static string $resource = CoordinatorScopeAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
