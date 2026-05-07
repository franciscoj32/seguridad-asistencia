<?php

namespace App\Filament\Resources\SupervisionVisits\Tables;

use App\Filament\Support\FilamentCompany;
use App\Models\CoordinatorProfile;
use App\Models\SupervisionVisit;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SupervisionVisitsTable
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
                    ->sortable()
                    ->searchable(),
                TextColumn::make('site.name')
                    ->label('Sede')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('post.name')
                    ->label('Puesto')
                    ->sortable()
                    ->searchable()
                    ->placeholder('Supervision de sede'),
                TextColumn::make('result')
                    ->label('Resultado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => SupervisionVisit::resultOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        SupervisionVisit::RESULT_OK => 'success',
                        SupervisionVisit::RESULT_OBSERVED => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('visited_at')
                    ->label('Visitado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('evidence_count')
                    ->label('Evidencias')
                    ->sortable(),
                TextColumn::make('coordinatorScopeAssignment.scope_type')
                    ->label('Cobertura origen')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state ? ($state === 'zone' ? 'Zona' : ($state === 'site' ? 'Sede' : 'Puesto')) : 'No enlazada')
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
                SelectFilter::make('result')
                    ->label('Resultado')
                    ->options(SupervisionVisit::resultOptions()),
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
