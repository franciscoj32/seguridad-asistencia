<?php

namespace App\Filament\Resources\SupervisionVisits\Schemas;

use App\Filament\Support\FilamentCompany;
use App\Models\CoordinatorProfile;
use App\Models\Post;
use App\Models\Site;
use App\Models\SupervisionVisit;
use App\Services\CoordinatorScopeResolver;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SupervisionVisitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Supervision de campo')
                    ->description('Registra la visita operativa del coordinador dentro de su cobertura vigente.')
                    ->schema([
                        Select::make('company_id')
                            ->label('Empresa')
                            ->options(fn (): array => FilamentCompany::companyOptions())
                            ->default(fn (): ?int => FilamentCompany::defaultCompanyId())
                            ->visible(fn (): bool => FilamentCompany::canSelectAnyCompany())
                            ->required()
                            ->searchable()
                            ->live(),
                        Select::make('coordinator_id')
                            ->label('Coordinador')
                            ->options(function ($get): array {
                                $user = auth()->user();
                                $companyId = $get('company_id') ?: FilamentCompany::defaultCompanyId();

                                if ($user?->hasAnyRole(['coordinator', 'coordinador_zonal', 'coordinador_campo'])) {
                                    $profile = $user->coordinatorProfile;

                                    return $profile ? [$profile->id => trim(sprintf('%s - %s', $profile->code, $user->name))] : [];
                                }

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
                            ->default(fn (): ?int => auth()->user()?->coordinatorProfile?->id)
                            ->disabled(fn (): bool => auth()->user()?->hasAnyRole(['coordinator', 'coordinador_zonal', 'coordinador_campo']) ?? false)
                            ->dehydrated()
                            ->required()
                            ->searchable(),
                        Select::make('site_id')
                            ->label('Sede')
                            ->options(function ($get): array {
                                $user = auth()->user();
                                $companyId = $get('company_id') ?: FilamentCompany::defaultCompanyId();

                                if ($user?->hasAnyRole(['coordinator', 'coordinador_zonal', 'coordinador_campo'])) {
                                    return app(CoordinatorScopeResolver::class)
                                        ->sitesFor($user)
                                        ->pluck('name', 'id')
                                        ->all();
                                }

                                return FilamentCompany::scopedOptions(Site::class, 'name', $companyId);
                            })
                            ->required()
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn ($set) => $set('post_id', null)),
                        Select::make('post_id')
                            ->label('Puesto')
                            ->options(function ($get): array {
                                $user = auth()->user();
                                $siteId = $get('site_id');
                                $companyId = $get('company_id') ?: FilamentCompany::defaultCompanyId();

                                if ($user?->hasAnyRole(['coordinator', 'coordinador_zonal', 'coordinador_campo'])) {
                                    return app(CoordinatorScopeResolver::class)
                                        ->postsFor($user)
                                        ->when($siteId, fn ($posts) => $posts->where('site_id', (int) $siteId))
                                        ->pluck('name', 'id')
                                        ->all();
                                }

                                return FilamentCompany::scopedOptions(
                                    Post::class,
                                    'name',
                                    $companyId,
                                    fn ($query) => $siteId ? $query->where('site_id', $siteId) : $query,
                                );
                            })
                            ->searchable()
                            ->helperText('Opcional: deja vacio para registrar supervision a nivel de sede.'),
                        DateTimePicker::make('visited_at')
                            ->label('Fecha y hora de visita')
                            ->default(now())
                            ->seconds(false)
                            ->required(),
                        Select::make('result')
                            ->label('Resultado')
                            ->options(SupervisionVisit::resultOptions())
                            ->native(false)
                            ->default(SupervisionVisit::RESULT_OK)
                            ->required(),
                    ])
                    ->columns(2),
                Section::make('Observacion y evidencia')
                    ->schema([
                        TextInput::make('latitude')
                            ->label('Latitud')
                            ->numeric()
                            ->step('0.0000001'),
                        TextInput::make('longitude')
                            ->label('Longitud')
                            ->numeric()
                            ->step('0.0000001'),
                        TextInput::make('evidence_count')
                            ->label('Cantidad de evidencias')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                        Textarea::make('notes')
                            ->label('Notas')
                            ->rows(4)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
