<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = [
        'key',
        'value_text',
        'value_json',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'value_json' => 'array',
        ];
    }
}
