<?php

namespace App\Filament\Resources\OperationalAlerts\Tables;

use App\Filament\Support\FilamentCompany;
use App\Models\CoordinatorProfile;
use App\Models\OperationalAlert;
use App\Services\OperationalAlertManager;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OperationalAlertsTable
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
                TextColumn::make('title')
                    ->label('Titulo')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => OperationalAlert::typeOptions()[$state] ?? $state),
                TextColumn::make('severity')
                    ->label('Severidad')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => OperationalAlert::severityOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        OperationalAlert::SEVERITY_INFO => 'info',
                        OperationalAlert::SEVERITY_WARNING => 'warning',
                        OperationalAlert::SEVERITY_HIGH => 'danger',
                        default => 'danger',
                    }),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => OperationalAlert::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        OperationalAlert::STATUS_OPEN => 'danger',
                        OperationalAlert::STATUS_ACKNOWLEDGED => 'warning',
                        OperationalAlert::STATUS_IN_PROGRESS => 'info',
                        OperationalAlert::STATUS_RESOLVED => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('site.name')
                    ->label('Sede')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('post.name')
                    ->label('Puesto')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('agent.name')
                    ->label('Agente')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('coordinator.user.name')
                    ->label('Coordinador')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('triggered_at')
                    ->label('Disparada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('company_id')
                    ->label('Empresa')
                    ->options(fn (): array => FilamentCompany::companyOptions())
                    ->visible(fn (): bool => FilamentCompany::shouldShowCompanyFilter()),
                SelectFilter::make('severity')
                    ->label('Severidad')
                    ->options(OperationalAlert::severityOptions()),
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(OperationalAlert::statusOptions()),
                SelectFilter::make('type')
                    ->label('Tipo')
                    ->options(OperationalAlert::typeOptions()),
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
                SelectFilter::make('agent_id')
                    ->label('Agente')
                    ->relationship('agent', 'name')
                    ->searchable(),
                SelectFilter::make('site_id')
                    ->label('Sede')
                    ->relationship('site', 'name')
                    ->searchable(),
                SelectFilter::make('post_id')
                    ->label('Puesto')
                    ->relationship('post', 'name')
                    ->searchable(),
                Filter::make('triggered_at')
                    ->label('Fecha')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('from')->label('Desde'),
                        \Filament\Forms\Components\DatePicker::make('until')->label('Hasta'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('triggered_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('triggered_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                Action::make('reconocer')
                    ->label('Reconocer')
                    ->color('warning')
                    ->visible(fn (OperationalAlert $record): bool => $record->status === OperationalAlert::STATUS_OPEN)
                    ->action(function (OperationalAlert $record): void {
                        app(OperationalAlertManager::class)->acknowledge($record, auth()->user());

                        Notification::make()->title('Alerta reconocida')->success()->send();
                    }),
                Action::make('resolver')
                    ->label('Resolver')
                    ->color('success')
                    ->visible(fn (OperationalAlert $record): bool => ! in_array($record->status, [OperationalAlert::STATUS_RESOLVED, OperationalAlert::STATUS_DISMISSED], true))
                    ->action(function (OperationalAlert $record): void {
                        app(OperationalAlertManager::class)->resolve($record, auth()->user());

                        Notification::make()->title('Alerta resuelta')->success()->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
