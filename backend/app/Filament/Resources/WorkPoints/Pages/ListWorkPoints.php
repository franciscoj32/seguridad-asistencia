<?php

namespace App\Filament\Resources\WorkPoints\Pages;

use App\Filament\Resources\WorkPoints\WorkPointResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWorkPoints extends ListRecords
{
    protected static string $resource = WorkPointResource::class;

    public function getSubheading(): ?string
    {
        return 'Modelo legacy en transicion. La estructura operativa nueva se administra desde Sedes y Puestos.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
