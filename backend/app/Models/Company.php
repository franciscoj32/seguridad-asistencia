<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'brand_name',
        'document_type',
        'document_number',
        'contact_name',
        'contact_phone',
        'contact_email',
        'address',
        'logo_path',
        'primary_color',
        'secondary_color',
        'timezone',
        'locale',
        'settings_json',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'settings_json' => 'array',
        ];
    }

    public function workPoints(): HasMany
    {
        return $this->hasMany(WorkPoint::class);
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    public function zones(): HasMany
    {
        return $this->hasMany(Zone::class);
    }

    public function serviceContracts(): HasMany
    {
        return $this->hasMany(ServiceContract::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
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
