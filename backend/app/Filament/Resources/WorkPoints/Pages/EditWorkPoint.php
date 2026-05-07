<?php

namespace App\Filament\Resources\WorkPoints\Pages;

use App\Filament\Resources\WorkPoints\WorkPointResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWorkPoint extends EditRecord
{
    protected static string $resource = WorkPointResource::class;

    public function getSubheading(): ?string
    {
        return 'Modelo legacy en transicion. Mantener solo por compatibilidad mientras migran APIs y panel.';
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
