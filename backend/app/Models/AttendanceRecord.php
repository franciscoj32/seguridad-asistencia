<?php

namespace App\Models;

use App\Services\OperationalAlertGenerator;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Model;

class AttendanceRecord extends Model
{
    protected $fillable = [
        'agent_id',
        'work_point_id',
        'shift_id',
        'type',
        'marked_at',
        'latitude',
        'longitude',
        'distance_meters',
        'status',
        'source',
        'marked_by_user_id',
        'reason',
        'device_id',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'marked_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'distance_meters' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $attendance): void {
            app(OperationalAlertGenerator::class)->fromEarlyCheckout($attendance);
        });
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function workPoint(): BelongsTo
    {
        return $this->belongsTo(WorkPoint::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function markedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by_user_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function manualLog(): HasOne
    {
        return $this->hasOne(ManualAttendanceLog::class);
    }

    public function operationalAlerts()
    {
        return $this->morphMany(OperationalAlert::class, 'source');
    }
}
