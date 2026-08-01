<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\Hall;
use App\Models\Instructor;
use App\Models\Schedule;
use App\Models\ScheduleTemplate;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ScheduleCalendarController extends Controller
{
    /**
     * Главная страница календаря расписаний (По неделям / По дням).
     */
    public function index(Request $request)
    {
        $clubs = Club::orderBy('name')->get(['id', 'name']);
        $templates = ScheduleTemplate::orderBy('title')->get(['id', 'title', 'description', 'duration']);

        return view('admin.schedule-calendar.index', [
            'clubs' => $clubs,
            'templates' => $templates,
        ]);
    }

    /**
     * AJAX: список залов и инструкторов клуба (для фильтра и формы).
     */
    public function meta(Request $request)
    {
        $clubId = $request->query('club_id');

        $halls = Hall::when($clubId, fn ($q) => $q->where('club_id', $clubId))
            ->orderBy('name')->get(['id', 'name', 'club_id']);

        $instructors = Instructor::when($clubId, fn ($q) => $q->where('club_id', $clubId))
            ->orderBy('name')->get(['id', 'name', 'club_id']);

        return response()->json([
            'halls' => $halls,
            'instructors' => $instructors,
        ]);
    }

    /**
     * AJAX: занятия за период (для сетки недели или одного дня).
     */
    public function events(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'club_id'    => 'nullable|exists:clubs,id',
        ]);

        $schedules = Schedule::query()
            ->with(['hall', 'instructor', 'club'])
            ->when($request->filled('club_id'), fn ($q) => $q->where('club_id', $request->query('club_id')))
            ->whereBetween('date', [$request->query('start_date'), $request->query('end_date')])
            ->orderBy('start_time')
            ->get()
            ->map(function (Schedule $s) {
                return [
                    'id'             => $s->id,
                    'club_id'        => $s->club_id,
                    'title'          => $s->title,
                    'description'    => $s->description,
                    'instructor_id'  => $s->instructor_id,
                    'instructor'     => optional($s->instructor)->name,
                    'hall_id'        => $s->hall_id,
                    'hall'           => optional($s->hall)->name,
                    'date'           => $s->date->toDateString(),
                    'start_time'     => substr($s->start_time, 0, 5),
                    'duration'       => (int) $s->duration,
                    'capacity'       => (int) $s->capacity,
                    'booked_count'   => (int) $s->booked_count,
                ];
            });

        return response()->json(['data' => $schedules]);
    }

    /**
     * AJAX: создать занятие (клик по пустой ячейке сетки).
     */
    public function store(Request $request)
    {
        $data = $this->validateSchedule($request);
        $schedule = Schedule::create($data);

        return response()->json(['message' => 'Занятие добавлено', 'id' => $schedule->id]);
    }

    /**
     * AJAX: обновить занятие.
     */
    public function update(Request $request, Schedule $schedule)
    {
        $data = $this->validateSchedule($request);
        $schedule->update($data);

        return response()->json(['message' => 'Занятие обновлено']);
    }

    /**
     * AJAX: удалить занятие.
     */
    public function destroy(Schedule $schedule)
    {
        $schedule->delete();

        return response()->json(['message' => 'Занятие удалено']);
    }

    private function validateSchedule(Request $request): array
    {
        return $request->validate([
            'club_id'       => 'nullable|exists:clubs,id',
            'title'         => 'required|string|max:255',
            'description'   => 'nullable|string',
            'instructor_id' => 'required|exists:instructors,id',
            'hall_id'       => 'required|exists:halls,id',
            'date'          => 'required|date',
            'start_time'    => 'required',
            'duration'      => 'required|integer|min:1',
            'capacity'      => 'required|integer|min:0',
            'booked_count'  => 'nullable|integer|min:0',
        ]);
    }
}
