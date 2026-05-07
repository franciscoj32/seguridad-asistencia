<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class CoordinatorAssignAgentRequest extends FormRequest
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
            'assigned_from' => ['required', 'date'],
            'assigned_until' => ['nullable', 'date', 'after:assigned_from'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
