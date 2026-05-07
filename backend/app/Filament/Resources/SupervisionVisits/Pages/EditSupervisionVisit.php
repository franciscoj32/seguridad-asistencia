<?php

namespace App\Filament\Resources\SupervisionVisits\Pages;

use App\Filament\Resources\SupervisionVisits\SupervisionVisitResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSupervisionVisit extends EditRecord
{
    protected static string $resource = SupervisionVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
