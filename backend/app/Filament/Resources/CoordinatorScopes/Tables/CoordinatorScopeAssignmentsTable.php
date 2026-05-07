<?php

namespace App\Filament\Resources\CoordinatorScopes\Tables;

use App\Filament\Support\FilamentCompany;
use App\Models\CoordinatorProfile;
use App\Models\CoordinatorScopeAssignment;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CoordinatorScopeAssignmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.name')
                    ->label('Empresa')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: ! FilamentCompany::canSelectAnyCompany()),
                TextColumn::make('coordinator.user.name')
                    ->label('Coordinador')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('coordinator.code')
                    ->label('Codigo')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('scope_type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => CoordinatorScopeAssignment::scopeTypeOptions()[$state] ?? $state)
                    ->color('info'),
                TextColumn::make('target')
                    ->label('Alcance')
                    ->state(fn (CoordinatorScopeAssignment $record): string => $record->targetName())
                    ->searchable(false),
                TextColumn::make('assignment_status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => CoordinatorScopeAssignment::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        CoordinatorScopeAssignment::STATUS_VIGENTE => 'success',
                        CoordinatorScopeAssignment::STATUS_SUSPENDIDO => 'warning',
                        CoordinatorScopeAssignment::STATUS_CANCELADO => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('window_status')
                    ->label('Vigencia')
                    ->badge()
                    ->state(fn (CoordinatorScopeAssignment $record): string => $record->windowStatus())
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Activa',
                        'future' => 'Futura',
                        'expired' => 'Vencida',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'future' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('starts_at')
                    ->label('Inicio')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label('Fin')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('Sin fin'),
                TextColumn::make('priority')
                    ->label('Prioridad')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('company_id')
                    ->label('Empresa')
                    ->options(fn (): array => FilamentCompany::companyOptions())
                    ->visible(fn (): bool => FilamentCompany::shouldShowCompanyFilter()),
                SelectFilter::make('coordinator_id')
                    ->label('Coordinador')
                    ->options(function (): array {
                        $query = FilamentCompany::applyContext(
                            CoordinatorProfile::query()->with('user')->where('is_active', true)
                        );

                        return $query
                            ->get()
                            ->mapWithKeys(fn (CoordinatorProfile $profile): array => [
                                $profile->id => trim(sprintf('%s - %s', $profile->code, $profile->user?->name)),
                            ])
                            ->all();
                    }),
                SelectFilter::make('scope_type')
                    ->label('Tipo')
                    ->options(CoordinatorScopeAssignment::scopeTypeOptions()),
                SelectFilter::make('assignment_status')
                    ->label('Estado')
                    ->options(CoordinatorScopeAssignment::statusOptions()),
                SelectFilter::make('window_status')
                    ->label('Vigencia')
                    ->options([
                        'active' => 'Activa',
                        'future' => 'Futura',
                        'expired' => 'Vencida',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if (! $value) {
                            return $query;
                        }

                        return $query->windowState($value);
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
