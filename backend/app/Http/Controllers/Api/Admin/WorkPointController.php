<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\WorkPoint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkPointController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $workPoints = WorkPoint::query()
            ->with('company')
            ->when($request->filled('company_id'), fn ($query) => $query->where('company_id', $request->integer('company_id')))
            ->orderBy('name')
            ->paginate(20);

        return response()->json($workPoints);
    }

    public function store(Request $request): JsonResponse
    {
        $workPoint = WorkPoint::create($request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:hospital,building,condominium,office,other'],
            'address' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'allowed_radius_meters' => ['required', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ]));

        return response()->json($workPoint->load('company'), 201);
    }

    public function show(WorkPoint $workPoint): JsonResponse
    {
        return response()->json($workPoint->load('company'));
    }

    public function update(Request $request, WorkPoint $workPoint): JsonResponse
    {
        $workPoint->update($request->validate([
            'company_id' => ['sometimes', 'exists:companies,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'in:hospital,building,condominium,office,other'],
            'address' => ['sometimes', 'string', 'max:255'],
            'latitude' => ['sometimes', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'numeric', 'between:-180,180'],
            'allowed_radius_meters' => ['sometimes', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ]));

        return response()->json($workPoint->fresh()->load('company'));
    }

    public function destroy(WorkPoint $workPoint): JsonResponse
    {
        $workPoint->delete();

        return response()->json(status: 204);
    }
}
