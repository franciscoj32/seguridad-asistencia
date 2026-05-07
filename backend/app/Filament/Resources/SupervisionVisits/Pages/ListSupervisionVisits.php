<?php

namespace App\Filament\Resources\SupervisionVisits\Pages;

use App\Filament\Resources\SupervisionVisits\SupervisionVisitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSupervisionVisits extends ListRecords
{
    protected static string $resource = SupervisionVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
