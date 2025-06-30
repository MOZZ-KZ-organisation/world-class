<?php

namespace App\Http\Controllers;

use App\Http\Resources\ScheduleResource;
use App\Models\Schedule;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $dates = Schedule::select('date')
            ->distinct()->orderBy('date')->pluck('date')->values();
        $page = max((int) $request->query('page', 1), 1);
        $totalPages = $dates->count();
        if ($page > $totalPages) {
            return response()->json([
                'data' => [],
                'meta' => [
                    'current_page' => $page,
                    'total_pages' => $totalPages,
                    'date' => null,
                ]
            ]);
        }
        $currentDate = $dates[$page - 1];
        $schedules = Schedule::with(['instructor', 'hall'])
            ->whereDate('date', $currentDate)
            ->orderBy('start_time')->get();
        return response()->json([
            'data' => ScheduleResource::collection($schedules),
            'meta' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'date' => $currentDate,
            ]
        ]);
    }

    public function show(Schedule $schedule)
    {
        return new ScheduleResource($schedule->load(['instructor', 'hall']));
    }
}
