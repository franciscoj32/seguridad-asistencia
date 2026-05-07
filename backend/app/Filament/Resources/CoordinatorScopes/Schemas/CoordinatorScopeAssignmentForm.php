<?php

namespace App\Filament\Resources\CoordinatorScopes\Schemas;

use App\Filament\Support\FilamentCompany;
use App\Models\CoordinatorProfile;
use App\Models\CoordinatorScopeAssignment;
use App\Models\Post;
use App\Models\Site;
use App\Models\Zone;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class CoordinatorScopeAssignmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Cobertura operativa')
                    ->description('Define el alcance real del coordinador por zona, sede o puesto y su vigencia.')
                    ->schema([
                        Select::make('company_id')
                            ->label('Empresa')
                            ->options(fn (): array => FilamentCompany::companyOptions())
                            ->default(fn (): ?int => FilamentCompany::defaultCompanyId())
                            ->visible(fn (): bool => FilamentCompany::canSelectAnyCompany())
                            ->required()
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn ($set) => $set('coordinator_id', null)),
                        Select::make('coordinator_id')
                            ->label('Coordinador')
                            ->options(function ($get): array {
                                $companyId = $get('company_id') ?: FilamentCompany::defaultCompanyId();

                                return CoordinatorProfile::query()
                                    ->forCompany($companyId)
                                    ->with('user')
                                    ->where('is_active', true)
                                    ->orderBy('code')
                                    ->get()
                                    ->mapWithKeys(fn (CoordinatorProfile $profile): array => [
                                        $profile->id => trim(sprintf('%s - %s', $profile->code, $profile->user?->name)),
                                    ])
                                    ->all();
                            })
                            ->required()
                            ->searchable(),
                        Select::make('scope_type')
                            ->label('Tipo de cobertura')
                            ->options(CoordinatorScopeAssignment::scopeTypeOptions())
                            ->native(false)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, $set): void {
                                if ($state !== CoordinatorScopeAssignment::SCOPE_TYPE_ZONE) {
                                    $set('zone_id', null);
                                }

                                if ($state !== CoordinatorScopeAssignment::SCOPE_TYPE_SITE) {
                                    $set('site_id', null);
                                }

                                if ($state !== CoordinatorScopeAssignment::SCOPE_TYPE_POST) {
                                    $set('post_id', null);
                                }
                            }),
                        Select::make('zone_id')
                            ->label('Zona')
                            ->options(fn ($get): array => FilamentCompany::scopedOptions(
                                Zone::class,
                                'name',
                                $get('company_id') ?: FilamentCompany::defaultCompanyId(),
                            ))
                            ->visible(fn ($get): bool => $get('scope_type') === CoordinatorScopeAssignment::SCOPE_TYPE_ZONE)
                            ->searchable(),
                        Select::make('site_id')
                            ->label('Sede')
                            ->options(fn ($get): array => FilamentCompany::scopedOptions(
                                Site::class,
                                'name',
                                $get('company_id') ?: FilamentCompany::defaultCompanyId(),
                            ))
                            ->visible(fn ($get): bool => $get('scope_type') === CoordinatorScopeAssignment::SCOPE_TYPE_SITE)
                            ->searchable(),
                        Select::make('post_id')
                            ->label('Puesto')
                            ->options(fn ($get): array => FilamentCompany::scopedOptions(
                                Post::class,
                                'name',
                                $get('company_id') ?: FilamentCompany::defaultCompanyId(),
                                fn (Builder $query) => $query->with('site'),
                            ))
                            ->visible(fn ($get): bool => $get('scope_type') === CoordinatorScopeAssignment::SCOPE_TYPE_POST)
                            ->searchable(),
                    ])
                    ->columns(2),
                Section::make('Vigencia y control')
                    ->schema([
                        DateTimePicker::make('starts_at')
                            ->label('Inicio de vigencia')
                            ->required()
                            ->seconds(false),
                        DateTimePicker::make('ends_at')
                            ->label('Fin de vigencia')
                            ->seconds(false),
                        Select::make('assignment_status')
                            ->label('Estado')
                            ->options(CoordinatorScopeAssignment::statusOptions())
                            ->default(CoordinatorScopeAssignment::STATUS_VIGENTE)
                            ->native(false)
                            ->required(),
                        TextInput::make('priority')
                            ->label('Prioridad')
                            ->numeric()
                            ->minValue(1),
                        Textarea::make('notes')
                            ->label('Notas')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
