<?php

use App\Models\User;
use App\Services\FilamentScreenProfiler;
use App\Services\LegacyWorkPointBackfillService;
use App\Services\OperationalAlertGenerator;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:backfill-legacy-work-points {--dry-run : Ejecuta el proceso en transaccion y revierte cambios}', function () {
    /** @var LegacyWorkPointBackfillService $service */
    $service = app(LegacyWorkPointBackfillService::class);
    $stats = $service->run((bool) $this->option('dry-run'));

    $this->table(
        ['Metric', 'Value'],
        collect($stats)->map(fn ($value, $key) => [$key, (string) $value])->all(),
    );
})->purpose('Backfill de work_points legacy hacia posts del modelo v3');

Artisan::command('app:report-legacy-work-point-mapping', function () {
    /** @var LegacyWorkPointBackfillService $service */
    $service = app(LegacyWorkPointBackfillService::class);
    $stats = $service->report();

    $this->table(
        ['Metric', 'Value'],
        collect($stats)->map(fn ($value, $key) => [$key, (string) $value])->all(),
    );
})->purpose('Reporte de conciliacion entre work_points y posts legacy');

Artisan::command('app:generate-operational-alerts', function () {
    /** @var OperationalAlertGenerator $generator */
    $generator = app(OperationalAlertGenerator::class);
    $alerts = $generator->generateUncoveredPostAlerts();

    $this->table(
        ['Metric', 'Value'],
        [
            ['generated_alerts', (string) $alerts->count()],
        ],
    );
})->purpose('Genera alertas automaticas iniciales como puestos sin cobertura');

Artisan::command('app:profile-filament-screens {--user=admin@seguridad.test : Email del usuario para perfilar}', function () {
    /** @var User|null $user */
    $user = User::query()->where('email', $this->option('user'))->first();

    if (! $user) {
        $this->error('No se encontro el usuario indicado para el perfilado.');

        return self::FAILURE;
    }

    /** @var FilamentScreenProfiler $profiler */
    $profiler = app(FilamentScreenProfiler::class);

    $results = $profiler->profile($user, [
        'Panel' => '/admin',
        'Empresas' => '/admin/companies',
        'Sedes' => '/admin/sites',
        'Puestos' => '/admin/posts',
        'Supervisiones' => '/admin/supervision-visits',
        'Incidencias' => '/admin/incidents',
        'Alertas operativas' => '/admin/operational-alerts',
        'Asistencia' => '/admin/attendance-records',
    ]);

    $this->table(
        ['Pantalla', 'Path', 'Status', 'Time ms', 'SQL ms', 'Queries', 'KB'],
        collect($results)->map(fn ($row) => [
            $row['screen'],
            $row['path'],
            $row['status'],
            $row['time_ms'],
            $row['sql_time_ms'],
            $row['query_count'],
            $row['response_kb'],
        ])->all(),
    );
})->purpose('Perfila tiempos y queries de pantallas clave de Filament');
