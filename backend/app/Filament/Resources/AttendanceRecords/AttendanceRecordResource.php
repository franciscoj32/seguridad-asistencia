<?php

namespace App\Filament\Resources\AttendanceRecords;

use App\Filament\Resources\AttendanceRecords\Pages\CreateAttendanceRecord;
use App\Filament\Resources\AttendanceRecords\Pages\EditAttendanceRecord;
use App\Filament\Resources\AttendanceRecords\Pages\ListAttendanceRecords;
use App\Filament\Resources\AttendanceRecords\Schemas\AttendanceRecordForm;
use App\Filament\Resources\AttendanceRecords\Tables\AttendanceRecordsTable;
use App\Models\AttendanceRecord;
use App\Services\CoordinatorScopeResolver;
use App\Services\CurrentCompanyContextResolver;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AttendanceRecordResource extends Resource
{
    protected static ?string $model = AttendanceRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;
    protected static ?string $navigationLabel = 'Asistencias';
    protected static ?string $modelLabel = 'asistencia';
    protected static ?string $pluralModelLabel = 'asistencias';
    protected static string|\UnitEnum|null $navigationGroup = 'Asistencia';
    protected static ?int $navigationSort = 50;

    public static function form(Schema $schema): Schema
    {
        return AttendanceRecordForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AttendanceRecordsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAttendanceRecords::route('/'),
            'create' => CreateAttendanceRecord::route('/create'),
            'edit' => EditAttendanceRecord::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'agent:id,name',
            'workPoint:id,company_id,name',
            'workPoint.company:id,name',
            'shift:id,name',
            'markedBy:id,name',
            'device:id,device_name',
        ]);
        $user = auth()->user();

        if ($user?->hasAnyRole(['coordinator', 'coordinador_zonal', 'coordinador_campo'])) {
            $workPointIds = app(CoordinatorScopeResolver::class)->legacyWorkPointIdsFor($user);

            return $query->whereIn('work_point_id', $workPointIds->all() ?: [0]);
        }

        if ($user && ! app(CurrentCompanyContextResolver::class)->isGlobalUser($user)) {
            $context = app(CurrentCompanyContextResolver::class)->resolveFor($user);

            return $query->whereHas('workPoint', function (Builder $workPointQuery) use ($context): void {
                if ($context->hasSelectedCompany()) {
                    $workPointQuery->where('company_id', $context->selectedCompanyId());
                } else {
                    $workPointQuery->whereIn('company_id', $context->companyIds());
                }
            });
        }

        return $query;
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole([
            'super_admin',
            'admin',
            'admin_empresa',
            'jefe_operaciones',
            'coordinator',
            'coordinador_zonal',
            'coordinador_campo',
        ]) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
