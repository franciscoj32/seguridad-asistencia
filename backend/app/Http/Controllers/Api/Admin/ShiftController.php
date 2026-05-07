<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Shift::query()->with('company')->orderBy('name')->paginate(20)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $shift = Shift::create($request->validate([
            'company_id' => ['nullable', 'exists:companies,id'],
            'name' => ['required', 'string', 'max:255'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'tolerance_minutes' => ['sometimes', 'integer', 'min:0'],
            'crosses_midnight' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]));

        return response()->json($shift->load('company'), 201);
    }

    public function show(Shift $shift): JsonResponse
    {
        return response()->json($shift->load('company'));
    }

    public function update(Request $request, Shift $shift): JsonResponse
    {
        $shift->update($request->validate([
            'company_id' => ['nullable', 'exists:companies,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'start_time' => ['sometimes', 'date_format:H:i'],
            'end_time' => ['sometimes', 'date_format:H:i'],
            'tolerance_minutes' => ['sometimes', 'integer', 'min:0'],
            'crosses_midnight' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]));

        return response()->json($shift->fresh()->load('company'));
    }

    public function destroy(Shift $shift): JsonResponse
    {
        $shift->delete();

        return response()->json(status: 204);
    }
}
