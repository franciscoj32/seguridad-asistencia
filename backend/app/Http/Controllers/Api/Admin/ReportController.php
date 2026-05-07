<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $records = AttendanceRecord::query()
            ->with(['agent', 'workPoint.company', 'shift'])
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('marked_at', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('marked_at', '<=', $request->date('date_to')))
            ->when($request->filled('agent_id'), fn ($query) => $query->where('agent_id', $request->integer('agent_id')))
            ->when($request->filled('work_point_id'), fn ($query) => $query->where('work_point_id', $request->integer('work_point_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest('marked_at')
            ->paginate(25);

        $summary = AttendanceRecord::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'summary' => $summary,
            'records' => $records,
        ]);
    }
}
