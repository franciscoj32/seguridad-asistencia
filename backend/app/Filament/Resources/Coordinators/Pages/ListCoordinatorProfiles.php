<?php

namespace App\Filament\Resources\Coordinators\Pages;

use App\Filament\Resources\Coordinators\CoordinatorProfileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCoordinatorProfiles extends ListRecords
{
    protected static string $resource = CoordinatorProfileResource::class;

    public function getSubheading(): ?string
    {
        return 'Personal responsable de supervisión, marcación manual y control operativo.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Registrar coordinador'),
        ];
    }
}
