<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Services\CoordinatorScopeAssignmentValidator;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class CoordinatorScopeAssignment extends Model
{
    use BelongsToCompany;

    public const SCOPE_TYPE_ZONE = 'zone';
    public const SCOPE_TYPE_SITE = 'site';
    public const SCOPE_TYPE_POST = 'post';

    public const STATUS_VIGENTE = 'vigente';
    public const STATUS_FINALIZADO = 'finalizado';
    public const STATUS_SUSPENDIDO = 'suspendido';
    public const STATUS_CANCELADO = 'cancelado';

    protected $fillable = [
        'coordinator_id',
        'company_id',
        'scope_type',
        'zone_id',
        'site_id',
        'post_id',
        'starts_at',
        'ends_at',
        'assignment_status',
        'priority',
        'notes',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'priority' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $assignment): void {
            if ($assignment->created_by_user_id === null && auth()->check()) {
                $assignment->created_by_user_id = auth()->id();
            }
        });

        static::saving(function (self $assignment): void {
            app(CoordinatorScopeAssignmentValidator::class)->validate($assignment);
        });
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(CoordinatorProfile::class, 'coordinator_id');
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function supervisionVisits(): HasMany
    {
        return $this->hasMany(SupervisionVisit::class);
    }

    public function scopeForCoordinator(Builder $query, int|CoordinatorProfile $coordinator): Builder
    {
        $coordinatorId = $coordinator instanceof CoordinatorProfile ? $coordinator->id : $coordinator;

        return $query->where($query->qualifyColumn('coordinator_id'), $coordinatorId);
    }

    public function scopeWithActiveStatus(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('assignment_status'), self::STATUS_VIGENTE);
    }

    public function scopeActiveAt(Builder $query, CarbonInterface|string|null $at = null): Builder
    {
        $at = $at instanceof CarbonInterface ? $at : ($at ? Carbon::parse($at) : now());

        return $query
            ->withActiveStatus()
            ->where($query->qualifyColumn('starts_at'), '<=', $at)
            ->where(function (Builder $window) use ($at): void {
                $window->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $at);
            });
    }

    public function scopeWindowState(Builder $query, string $state, CarbonInterface|string|null $at = null): Builder
    {
        $at = $at instanceof CarbonInterface ? $at : ($at ? Carbon::parse($at) : now());

        return match ($state) {
            'active' => $query
                ->where('starts_at', '<=', $at)
                ->where(function (Builder $window) use ($at): void {
                    $window->whereNull('ends_at')
                        ->orWhere('ends_at', '>=', $at);
                }),
            'future' => $query->where('starts_at', '>', $at),
            'expired' => $query->whereNotNull('ends_at')->where('ends_at', '<', $at),
            default => $query,
        };
    }

    public static function scopeTypeOptions(): array
    {
        return [
            self::SCOPE_TYPE_ZONE => 'Zona',
            self::SCOPE_TYPE_SITE => 'Sede',
            self::SCOPE_TYPE_POST => 'Puesto',
        ];
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_VIGENTE => 'Vigente',
            self::STATUS_FINALIZADO => 'Finalizado',
            self::STATUS_SUSPENDIDO => 'Suspendido',
            self::STATUS_CANCELADO => 'Cancelado',
        ];
    }

    public function targetName(): string
    {
        return match ($this->scope_type) {
            self::SCOPE_TYPE_ZONE => $this->zone?->name ?? 'Zona no disponible',
            self::SCOPE_TYPE_SITE => $this->site?->name ?? 'Sede no disponible',
            self::SCOPE_TYPE_POST => $this->post?->name ?? 'Puesto no disponible',
            default => 'Cobertura no definida',
        };
    }

    public function windowStatus(CarbonInterface|string|null $at = null): string
    {
        $at = $at instanceof CarbonInterface ? $at : ($at ? Carbon::parse($at) : now());

        if ($this->starts_at->gt($at)) {
            return 'future';
        }

        if ($this->ends_at && $this->ends_at->lt($at)) {
            return 'expired';
        }

        return 'active';
    }
}
