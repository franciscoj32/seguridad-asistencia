<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Services\SupervisionVisitValidator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class SupervisionVisit extends Model
{
    use BelongsToCompany;

    public const RESULT_OK = 'conforme';
    public const RESULT_OBSERVED = 'observado';
    public const RESULT_CRITICAL = 'critico';

    protected $fillable = [
        'company_id',
        'coordinator_id',
        'coordinator_scope_assignment_id',
        'site_id',
        'post_id',
        'visited_at',
        'latitude',
        'longitude',
        'result',
        'notes',
        'evidence_count',
    ];

    protected function casts(): array
    {
        return [
            'visited_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'evidence_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $visit): void {
            app(SupervisionVisitValidator::class)->validate($visit);
        });
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(CoordinatorProfile::class, 'coordinator_id');
    }

    public function coordinatorScopeAssignment(): BelongsTo
    {
        return $this->belongsTo(CoordinatorScopeAssignment::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public static function resultOptions(): array
    {
        return [
            self::RESULT_OK => 'Conforme',
            self::RESULT_OBSERVED => 'Observado',
            self::RESULT_CRITICAL => 'Critico',
        ];
    }

    public function targetLabel(): string
    {
        if ($this->post) {
            return sprintf('%s / %s', $this->site?->name ?? 'Sede', $this->post->name);
        }

        return $this->site?->name ?? 'Sede no disponible';
    }

    public function recencyState(): string
    {
        if ($this->visited_at->isToday()) {
            return 'today';
        }

        if ($this->visited_at->gt(Carbon::now()->subDays(7))) {
            return 'recent';
        }

        return 'historic';
    }
}
