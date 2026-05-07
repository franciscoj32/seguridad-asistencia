<?php

namespace Database\Seeders;

use App\Models\AgentAssignment;
use App\Models\AgentProfile;
use App\Models\AttendanceRecord;
use App\Models\Company;
use App\Models\CoordinatorProfile;
use App\Models\Device;
use App\Models\Shift;
use App\Models\User;
use App\Models\WorkPoint;
use App\Services\LegacyWorkPointBackfillService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $company = Company::updateOrCreate(
            ['document_type' => 'RUC', 'document_number' => '20123456789'],
            [
                'name' => 'Empresa Demo de Seguridad SAC',
                'slug' => 'empresa-demo-seguridad',
                'brand_name' => 'Seguridad Demo',
                'contact_name' => 'Operaciones Demo',
                'contact_phone' => '999111222',
                'contact_email' => 'operaciones@demo-seguridad.test',
                'address' => 'Av. Javier Prado Este 1234, Lima',
                'primary_color' => '#0F172A',
                'secondary_color' => '#A16207',
                'timezone' => 'America/Lima',
                'locale' => 'es_PE',
                'is_active' => true,
            ],
        );

        $workPoints = collect([
            [
                'name' => 'Hospital Almenara',
                'type' => 'hospital',
                'address' => 'Av. Grau 800, Lima',
                'latitude' => -12.0681200,
                'longitude' => -77.0337700,
                'allowed_radius_meters' => 80,
            ],
            [
                'name' => 'Edificio Corporativo Demo',
                'type' => 'building',
                'address' => 'Av. Paseo de la Republica 3500, San Isidro',
                'latitude' => -12.0995400,
                'longitude' => -77.0276500,
                'allowed_radius_meters' => 70,
            ],
            [
                'name' => 'Clinica Demo',
                'type' => 'hospital',
                'address' => 'Av. Guardia Civil 900, San Borja',
                'latitude' => -12.0912100,
                'longitude' => -77.0029400,
                'allowed_radius_meters' => 90,
            ],
        ])->map(fn (array $workPoint) => WorkPoint::updateOrCreate(
            ['company_id' => $company->id, 'name' => $workPoint['name']],
            $workPoint + ['company_id' => $company->id, 'is_active' => true],
        ));

        $dayShift = Shift::updateOrCreate(
            ['company_id' => $company->id, 'name' => 'Turno Dia'],
            [
                'start_time' => '07:00',
                'end_time' => '19:00',
                'tolerance_minutes' => 10,
                'crosses_midnight' => false,
                'is_active' => true,
            ],
        );

        $nightShift = Shift::updateOrCreate(
            ['company_id' => $company->id, 'name' => 'Turno Noche'],
            [
                'start_time' => '19:00',
                'end_time' => '07:00',
                'tolerance_minutes' => 10,
                'crosses_midnight' => true,
                'is_active' => true,
            ],
        );

        $admin = $this->createUserWithRole(
            role: 'admin',
            name: 'Administrador Demo',
            email: 'admin@seguridad.test',
            username: 'admin.demo',
            phone: '900000001',
            password: 'password',
        );

        $coordinators = collect([
            [
                'name' => 'Coordinador Norte',
                'email' => 'coordinador1@seguridad.test',
                'username' => 'coord.norte',
                'phone' => '900000011',
                'code' => 'COORD-001',
            ],
            [
                'name' => 'Coordinador Sur',
                'email' => 'coordinador2@seguridad.test',
                'username' => 'coord.sur',
                'phone' => '900000012',
                'code' => 'COORD-002',
            ],
        ])->map(function (array $data) use ($company): User {
            $user = $this->createUserWithRole(
                role: 'coordinator',
                name: $data['name'],
                email: $data['email'],
                username: $data['username'],
                phone: $data['phone'],
                password: 'password',
            );

            CoordinatorProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'company_id' => $company->id,
                    'document_type' => 'DNI',
                    'document_number' => fake()->unique()->numerify('########'),
                    'code' => $data['code'],
                    'is_active' => true,
                ],
            );

            return $user;
        });

        $agents = collect(range(1, 10))->map(function (int $index) use ($company): User {
            $user = $this->createUserWithRole(
                role: 'agent',
                name: "Agente Demo {$index}",
                email: "agente{$index}@seguridad.test",
                username: "agente.demo{$index}",
                phone: '9100000'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                password: 'password',
            );

            AgentProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'company_id' => $company->id,
                    'document_type' => 'DNI',
                    'document_number' => str_pad((string) (70000000 + $index), 8, '0', STR_PAD_LEFT),
                    'code' => 'AGENT-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                    'emergency_contact_name' => 'Contacto '.$index,
                    'emergency_contact_phone' => '9800000'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                    'hire_date' => now()->subMonths($index)->toDateString(),
                    'is_active' => true,
                ],
            );

            Device::updateOrCreate(
                ['device_uuid' => sprintf('00000000-0000-0000-0000-%012d', $index)],
                [
                    'user_id' => $user->id,
                    'device_name' => 'Android Demo '.$index,
                    'platform' => 'android',
                    'app_version' => '1.0.0',
                    'last_seen_at' => now()->subMinutes($index),
                    'is_trusted' => true,
                    'is_active' => true,
                ],
            );

            return $user;
        });

        foreach ($agents as $index => $agent) {
            $workPoint = $workPoints[$index % $workPoints->count()];
            $coordinator = $coordinators[$index % $coordinators->count()];
            $shift = $index % 2 === 0 ? $dayShift : $nightShift;

            AgentAssignment::updateOrCreate(
                [
                    'agent_id' => $agent->id,
                    'work_point_id' => $workPoint->id,
                    'assigned_from' => now()->startOfDay(),
                ],
                [
                    'coordinator_id' => $coordinator->id,
                    'shift_id' => $shift->id,
                    'assigned_until' => null,
                    'is_active' => true,
                    'notes' => 'Asignacion demo inicial',
                    'created_by_user_id' => $admin->id,
                ],
            );
        }

        $sampleAssignments = AgentAssignment::query()
            ->with('agent')
            ->take(3)
            ->get();

        foreach ($sampleAssignments as $offset => $assignment) {
            $device = Device::query()->where('user_id', $assignment->agent_id)->first();
            $workPoint = $assignment->workPoint;

            AttendanceRecord::updateOrCreate(
                [
                    'agent_id' => $assignment->agent_id,
                    'type' => 'check_in',
                    'marked_at' => now()->subHours(8 - $offset),
                ],
                [
                    'work_point_id' => $assignment->work_point_id,
                    'shift_id' => $assignment->shift_id,
                    'latitude' => $workPoint->latitude,
                    'longitude' => $workPoint->longitude,
                    'distance_meters' => 5,
                    'status' => 'valid',
                    'source' => 'mobile_app',
                    'marked_by_user_id' => null,
                    'reason' => null,
                    'device_id' => $device?->id,
                    'ip_address' => '192.168.1.100',
                    'user_agent' => 'Demo Seeder Agent',
                ],
            );

            AttendanceRecord::updateOrCreate(
                [
                    'agent_id' => $assignment->agent_id,
                    'type' => 'check_out',
                    'marked_at' => now()->subHours(1 - $offset),
                ],
                [
                    'work_point_id' => $assignment->work_point_id,
                    'shift_id' => $assignment->shift_id,
                    'latitude' => $workPoint->latitude,
                    'longitude' => $workPoint->longitude,
                    'distance_meters' => 7,
                    'status' => 'valid',
                    'source' => 'mobile_app',
                    'marked_by_user_id' => null,
                    'reason' => null,
                    'device_id' => $device?->id,
                    'ip_address' => '192.168.1.100',
                    'user_agent' => 'Demo Seeder Agent',
                ],
            );
        }

        app(LegacyWorkPointBackfillService::class)->run();
    }

    private function createUserWithRole(
        string $role,
        string $name,
        string $email,
        string $username,
        string $phone,
        string $password,
    ): User {
        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'username' => $username,
                'phone' => $phone,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $user->syncRoles([$role]);

        return $user;
    }
}
