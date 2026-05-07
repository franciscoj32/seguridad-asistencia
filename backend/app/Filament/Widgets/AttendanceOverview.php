<?php

namespace App\Filament\Widgets;

use App\Models\AgentAssignment;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AttendanceOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $today = Carbon::today();

        return [
            Stat::make('Marcaciones válidas hoy', (string) AttendanceRecord::query()
                ->whereDate('marked_at', $today)
                ->where('status', 'valid')
                ->count())
                ->description('Ingresos y salidas dentro del radio permitido'),
            Stat::make('Intentos fuera de zona hoy', (string) AttendanceRecord::query()
                ->whereDate('marked_at', $today)
                ->where('status', 'out_of_range')
                ->count())
                ->description('Alertas que requieren revisión'),
            Stat::make('Marcaciones manuales hoy', (string) AttendanceRecord::query()
                ->whereDate('marked_at', $today)
                ->where('status', 'manual')
                ->count())
                ->description('Registradas por coordinadores'),
            Stat::make('Agentes activos', (string) User::role('agent')
                ->where('is_active', true)
                ->count())
                ->description('Usuarios de campo habilitados'),
            Stat::make('Asignaciones activas', (string) AgentAssignment::query()
                ->where('is_active', true)
                ->count())
                ->description('Puntos con cobertura operativa'),
        ];
    }
}
