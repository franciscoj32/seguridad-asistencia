<?php

namespace App\Filament\Resources\Incidents\Schemas;

use App\Filament\Support\FilamentCompany;
use App\Models\Incident;
use App\Models\Post;
use App\Models\Site;
use App\Services\CoordinatorScopeResolver;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class IncidentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Incidencia operativa')
                    ->description('Registra una novedad humana separada de las alertas automaticas del sistema.')
                    ->schema([
                        Select::make('company_id')
                            ->label('Empresa')
                            ->options(fn (): array => FilamentCompany::companyOptions())
                            ->default(fn (): ?int => FilamentCompany::defaultCompanyId())
                            ->visible(fn (): bool => FilamentCompany::canSelectAnyCompany())
                            ->required()
                            ->searchable()
                            ->live(),
                        Select::make('reporter_user_id')
                            ->label('Reportante')
                            ->options(fn (): array => auth()->user() ? [auth()->id() => auth()->user()->name] : [])
                            ->default(fn (): ?int => auth()->id())
                            ->disabled()
                            ->dehydrated()
                            ->required(),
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
                            ->helperText('Opcional: si se especifica un puesto, la sede se completa o valida contra ese puesto.'),
                        Select::make('type')
                            ->label('Tipo')
                            ->options(Incident::typeOptions())
                            ->native(false)
                            ->required(),
                        Select::make('severity')
                            ->label('Severidad')
                            ->options(Incident::severityOptions())
                            ->native(false)
                            ->required(),
                        Select::make('status')
                            ->label('Estado')
                            ->options(Incident::statusOptions())
                            ->default(Incident::STATUS_OPEN)
                            ->native(false)
                            ->required(),
                        DateTimePicker::make('occurred_at')
                            ->label('Fecha y hora del hecho')
                            ->default(now())
                            ->seconds(false)
                            ->required(),
                    ])
                    ->columns(2),
                Section::make('Detalle y evidencia')
                    ->schema([
                        Textarea::make('description')
                            ->label('Descripcion')
                            ->rows(5)
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('evidence_path')
                            ->label('Ruta de evidencia')
                            ->maxLength(255),
                        Textarea::make('metadata_json')
                            ->label('Metadata JSON')
                            ->rows(3)
                            ->helperText('Opcional. Se conserva simple por ahora mientras llega el almacenamiento de evidencias.')
                            ->formatStateUsing(fn ($state): string => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '' : (string) ($state ?? ''))
                            ->dehydrateStateUsing(function ($state): ?array {
                                if (! filled($state)) {
                                    return null;
                                }

                                $decoded = json_decode((string) $state, true);

                                return is_array($decoded) ? $decoded : ['raw' => (string) $state];
                            })
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
