<?php

namespace App\Filament\Resources\WorkPoints\Pages;

use App\Filament\Resources\WorkPoints\WorkPointResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWorkPoint extends CreateRecord
{
    protected static string $resource = WorkPointResource::class;

    public function getSubheading(): ?string
    {
        return 'Modelo legacy en transicion. Evita crear nuevos puntos si el flujo ya puede vivir en Puestos.';
    }
}
