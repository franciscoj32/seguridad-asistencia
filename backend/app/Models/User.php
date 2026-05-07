<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'phone',
        'password',
        'is_active',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function agentProfile(): HasOne
    {
        return $this->hasOne(AgentProfile::class);
    }

    public function coordinatorProfile(): HasOne
    {
        return $this->hasOne(CoordinatorProfile::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function agentAssignments(): HasMany
    {
        return $this->hasMany(AgentAssignment::class, 'agent_id');
    }

    public function coordinatedAssignments(): HasMany
    {
        return $this->hasMany(AgentAssignment::class, 'coordinator_id');
    }

    public function createdAssignments(): HasMany
    {
        return $this->hasMany(AgentAssignment::class, 'created_by_user_id');
    }

    public function shiftAssignments(): HasMany
    {
        return $this->hasMany(ShiftAssignment::class, 'agent_id');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'agent_id');
    }

    public function markedAttendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'marked_by_user_id');
    }

    public function manualAttendanceLogsAsCoordinator(): HasMany
    {
        return $this->hasMany(ManualAttendanceLog::class, 'coordinator_id');
    }

    public function manualAttendanceLogsAsAgent(): HasMany
    {
        return $this->hasMany(ManualAttendanceLog::class, 'agent_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function createdCoordinatorScopeAssignments(): HasMany
    {
        return $this->hasMany(CoordinatorScopeAssignment::class, 'created_by_user_id');
    }

    public function reportedIncidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'reporter_user_id');
    }

    public function assignedIncidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'agent_id');
    }

    public function reviewedIncidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'reviewed_by_user_id');
    }

    public function operationalAlerts(): HasMany
    {
        return $this->hasMany(OperationalAlert::class, 'agent_id');
    }

    public function acknowledgedOperationalAlerts(): HasMany
    {
        return $this->hasMany(OperationalAlert::class, 'acknowledged_by_user_id');
    }

    public function resolvedOperationalAlerts(): HasMany
    {
        return $this->hasMany(OperationalAlert::class, 'resolved_by_user_id');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->hasAnyRole([
            'super_admin',
            'admin',
            'admin_empresa',
            'jefe_operaciones',
            'coordinator',
            'coordinador_zonal',
            'coordinador_campo',
        ]);
    }
}
