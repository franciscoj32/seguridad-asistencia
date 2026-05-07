<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'site_id',
        'zone_id',
        'service_contract_id',
        'legacy_work_point_id',
        'code',
        'name',
        'type',
        'address',
        'latitude',
        'longitude',
        'allowed_radius_meters',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'allowed_radius_meters' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function serviceContract(): BelongsTo
    {
        return $this->belongsTo(ServiceContract::class);
    }

    public function legacyWorkPoint(): BelongsTo
    {
        return $this->belongsTo(WorkPoint::class, 'legacy_work_point_id');
    }

    public function coordinatorScopeAssignments(): HasMany
    {
        return $this->hasMany(CoordinatorScopeAssignment::class);
    }

    public function supervisionVisits(): HasMany
    {
        return $this->hasMany(SupervisionVisit::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function operationalAlerts(): HasMany
    {
        return $this->hasMany(OperationalAlert::class);
    }
}
