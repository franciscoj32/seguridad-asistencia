<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'parent_site_id',
        'zone_id',
        'code',
        'name',
        'type',
        'origin',
        'address',
        'latitude',
        'longitude',
        'contact_name',
        'contact_phone',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_site_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_site_id');
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function serviceContracts(): HasMany
    {
        return $this->hasMany(ServiceContract::class);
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
