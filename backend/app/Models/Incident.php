<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Services\IncidentValidator;
use App\Services\OperationalAlertGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends Model
{
    use BelongsToCompany;

    public const STATUS_OPEN = 'abierto';
    public const STATUS_IN_REVIEW = 'en_revision';
    public const STATUS_RESOLVED = 'resuelto';
    public const STATUS_CLOSED = 'cerrado';
    public const STATUS_DISMISSED = 'descartado';

    public const SEVERITY_LOW = 'baja';
    public const SEVERITY_MEDIUM = 'media';
    public const SEVERITY_HIGH = 'alta';
    public const SEVERITY_CRITICAL = 'critica';

    protected $fillable = [
        'company_id',
        'reporter_user_id',
        'site_id',
        'post_id',
        'agent_id',
        'coordinator_id',
        'type',
        'severity',
        'occurred_at',
        'description',
        'status',
        'evidence_path',
        'metadata_json',
        'reviewed_by_user_id',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'metadata_json' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $incident): void {
            app(IncidentValidator::class)->validate($incident);
        });

        static::saved(function (self $incident): void {
            app(OperationalAlertGenerator::class)->fromCriticalIncident($incident);
        });
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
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

    public function reviewedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function operationalAlerts()
    {
        return $this->morphMany(OperationalAlert::class, 'source');
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_OPEN => 'Abierto',
            self::STATUS_IN_REVIEW => 'En revision',
            self::STATUS_RESOLVED => 'Resuelto',
            self::STATUS_CLOSED => 'Cerrado',
            self::STATUS_DISMISSED => 'Descartado',
        ];
    }

    public static function severityOptions(): array
    {
        return [
            self::SEVERITY_LOW => 'Baja',
            self::SEVERITY_MEDIUM => 'Media',
            self::SEVERITY_HIGH => 'Alta',
            self::SEVERITY_CRITICAL => 'Critica',
        ];
    }

    public static function typeOptions(): array
    {
        return [
            'ausencia' => 'Ausencia',
            'tardanza' => 'Tardanza',
            'abandono_puesto' => 'Abandono de puesto',
            'salud' => 'Salud',
            'emergencia' => 'Emergencia',
            'conducta' => 'Conducta',
            'seguridad' => 'Seguridad',
            'equipo' => 'Equipo',
            'cliente' => 'Cliente',
            'otro' => 'Otro',
        ];
    }

    public function targetLabel(): string
    {
        if ($this->post) {
            return sprintf('%s / %s', $this->site?->name ?? 'Sede', $this->post->name);
        }

        if ($this->site) {
            return $this->site->name;
        }

        return 'Incidencia general';
    }
}
