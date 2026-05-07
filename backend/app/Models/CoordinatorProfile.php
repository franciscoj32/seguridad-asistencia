<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class CoordinatorProfile extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'user_id',
        'company_id',
        'document_type',
        'document_number',
        'code',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeAssignments(): HasMany
    {
        return $this->hasMany(CoordinatorScopeAssignment::class, 'coordinator_id');
    }

    public function supervisionVisits(): HasMany
    {
        return $this->hasMany(SupervisionVisit::class, 'coordinator_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'coordinator_id');
    }

    public function operationalAlerts(): HasMany
    {
        return $this->hasMany(OperationalAlert::class, 'coordinator_id');
    }
}
