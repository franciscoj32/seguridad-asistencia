<?php

namespace App\Filament\Resources\Incidents\Tables;

use App\Filament\Support\FilamentCompany;
use App\Models\Incident;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class IncidentsTable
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
                TextColumn::make('reporter.name')
                    ->label('Reportante')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('site.name')
                    ->label('Sede')
                    ->sortable()
                    ->searchable()
                    ->placeholder('General'),
                TextColumn::make('post.name')
                    ->label('Puesto')
                    ->sortable()
                    ->searchable()
                    ->placeholder('Sin puesto'),
                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Incident::typeOptions()[$state] ?? $state),
                TextColumn::make('severity')
                    ->label('Severidad')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Incident::severityOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        Incident::SEVERITY_LOW => 'gray',
                        Incident::SEVERITY_MEDIUM => 'info',
                        Incident::SEVERITY_HIGH => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Incident::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        Incident::STATUS_OPEN => 'danger',
                        Incident::STATUS_IN_REVIEW => 'warning',
                        Incident::STATUS_RESOLVED => 'success',
                        Incident::STATUS_CLOSED => 'gray',
                        default => 'info',
                    }),
                TextColumn::make('occurred_at')
                    ->label('Ocurrido')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('reviewedByUser.name')
                    ->label('Revisado por')
                    ->toggleable()
                    ->placeholder('Pendiente'),
            ])
            ->filters([
                SelectFilter::make('company_id')
                    ->label('Empresa')
                    ->options(fn (): array => FilamentCompany::companyOptions())
                    ->visible(fn (): bool => FilamentCompany::shouldShowCompanyFilter()),
                SelectFilter::make('site_id')
                    ->label('Sede')
                    ->relationship('site', 'name')
                    ->searchable(),
                SelectFilter::make('post_id')
                    ->label('Puesto')
                    ->relationship('post', 'name')
                    ->searchable(),
                SelectFilter::make('severity')
                    ->label('Severidad')
                    ->options(Incident::severityOptions()),
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(Incident::statusOptions()),
                SelectFilter::make('reporter_user_id')
                    ->label('Reportante')
                    ->relationship('reporter', 'name')
                    ->searchable(),
                Filter::make('occurred_at')
                    ->label('Fecha')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('from')->label('Desde'),
                        \Filament\Forms\Components\DatePicker::make('until')->label('Hasta'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('occurred_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('occurred_at', '<=', $date));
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
