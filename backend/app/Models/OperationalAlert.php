<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Services\OperationalAlertValidator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class OperationalAlert extends Model
{
    use BelongsToCompany;

    public const SEVERITY_INFO = 'info';
    public const SEVERITY_WARNING = 'warning';
    public const SEVERITY_HIGH = 'high';
    public const SEVERITY_CRITICAL = 'critical';

    public const STATUS_OPEN = 'abierta';
    public const STATUS_ACKNOWLEDGED = 'reconocida';
    public const STATUS_IN_PROGRESS = 'en_proceso';
    public const STATUS_RESOLVED = 'resuelta';
    public const STATUS_DISMISSED = 'descartada';

    protected $fillable = [
        'company_id',
        'type',
        'severity',
        'status',
        'title',
        'message',
        'source_type',
        'source_id',
        'site_id',
        'post_id',
        'agent_id',
        'coordinator_id',
        'triggered_at',
        'acknowledged_at',
        'acknowledged_by_user_id',
        'resolved_at',
        'resolved_by_user_id',
        'metadata_json',
    ];

    protected function casts(): array
    {
        return [
            'triggered_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'resolved_at' => 'datetime',
            'metadata_json' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $alert): void {
            app(OperationalAlertValidator::class)->validate($alert);
        });
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(CoordinatorProfile::class, 'coordinator_id');
    }

    public function acknowledgedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by_user_id');
    }

    public function resolvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }

    public static function severityOptions(): array
    {
        return [
            self::SEVERITY_INFO => 'Info',
            self::SEVERITY_WARNING => 'Warning',
            self::SEVERITY_HIGH => 'High',
            self::SEVERITY_CRITICAL => 'Critical',
        ];
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_OPEN => 'Abierta',
            self::STATUS_ACKNOWLEDGED => 'Reconocida',
            self::STATUS_IN_PROGRESS => 'En proceso',
            self::STATUS_RESOLVED => 'Resuelta',
            self::STATUS_DISMISSED => 'Descartada',
        ];
    }

    public static function typeOptions(): array
    {
        return [
            'ausencia' => 'Ausencia',
            'salida_anticipada' => 'Salida anticipada',
            'gps_fuera_radio' => 'GPS fuera de radio',
            'incidente_critico' => 'Incidente critico',
            'supervision_vencida' => 'Supervision vencida',
            'puesto_sin_cobertura' => 'Puesto sin cobertura',
            'coordinador_sin_cobertura' => 'Coordinador sin cobertura',
            'otro' => 'Otro',
        ];
    }
}
