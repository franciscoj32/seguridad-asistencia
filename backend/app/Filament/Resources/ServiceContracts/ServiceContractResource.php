<?php

namespace App\Filament\Resources\ServiceContracts;

use App\Filament\Resources\ServiceContracts\Pages\CreateServiceContract;
use App\Filament\Resources\ServiceContracts\Pages\EditServiceContract;
use App\Filament\Resources\ServiceContracts\Pages\ListServiceContracts;
use App\Filament\Resources\ServiceContracts\Schemas\ServiceContractForm;
use App\Filament\Resources\ServiceContracts\Tables\ServiceContractsTable;
use App\Filament\Resources\Support\CompanyAwareResource;
use App\Models\ServiceContract;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ServiceContractResource extends CompanyAwareResource
{
    protected static ?string $model = ServiceContract::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;
    protected static ?string $navigationLabel = 'Servicios contratados';
    protected static ?string $modelLabel = 'servicio contratado';
    protected static ?string $pluralModelLabel = 'servicios contratados';
    protected static string|\UnitEnum|null $navigationGroup = 'Estructura operativa';
    protected static ?int $navigationSort = 40;
    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ServiceContractForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServiceContractsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceContracts::route('/'),
            'create' => CreateServiceContract::route('/create'),
            'edit' => EditServiceContract::route('/{record}/edit'),
        ];
    }
}
