<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class CoordinatorManualAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'agent_id' => ['required', 'exists:users,id'],
            'work_point_id' => ['required', 'exists:work_points,id'],
            'shift_id' => ['nullable', 'exists:shifts,id'],
            'type' => ['required', 'in:check_in,check_out'],
            'marked_at' => ['required', 'date'],
            'reason' => ['required', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
