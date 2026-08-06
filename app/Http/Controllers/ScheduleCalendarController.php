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
     *
     * Помимо обычных записей возвращает "виртуальные" повторы серий
     * (is_recurring = true) на недели вперёд — с тем же днём недели и
     * временем, что и у исходной записи. Если для конкретной даты серии
     * уже есть точечное исключение (recurrence_source_id заполнен) —
     * используется оно вместо виртуального повтора (правка или отмена).
     */
    public function events(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'club_id'    => 'nullable|exists:clubs,id',
        ]);

        $start = Carbon::parse($request->query('start_date'))->startOfDay();
        $end = Carbon::parse($request->query('end_date'))->endOfDay();

        $baseQuery = Schedule::query()
            ->with(['hall', 'instructor', 'club'])
            ->when($request->filled('club_id'), fn ($q) => $q->where('club_id', $request->query('club_id')));

        // 1) Обычные записи + точечные исключения серий, чья дата попадает в диапазон.
        $explicit = (clone $baseQuery)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get();

        // Даты серий, для которых на этот диапазон уже есть точечное исключение —
        // чтобы не сгенерировать для них ещё и виртуальный повтор.
        $overriddenPairs = $explicit
            ->whereNotNull('recurrence_source_id')
            ->map(fn ($s) => $s->recurrence_source_id . '_' . $s->date->toDateString())
            ->flip();

        $result = $explicit
            ->reject(fn (Schedule $s) => $s->recurrence_source_id && $s->is_cancelled)
            ->map(fn (Schedule $s) => $this->presentSchedule($s));

        // 2) Серии, начавшиеся раньше этого диапазона — досчитываем виртуальные
        // повторы на недели, попавшие в текущий диапазон.
        $series = (clone $baseQuery)
            ->where('is_recurring', true)
            ->where('date', '<', $start->toDateString())
            ->get();

        foreach ($series as $master) {
            $targetDow = Carbon::parse($master->date)->dayOfWeek;
            $occurrence = $start->copy();
            while ($occurrence->dayOfWeek !== $targetDow) {
                $occurrence->addDay();
            }

            while ($occurrence->lte($end)) {
                $key = $master->id . '_' . $occurrence->toDateString();
                if (!$overriddenPairs->has($key)) {
                    $virtual = $master->replicate();
                    $virtual->date = $occurrence->toDateString();
                    $result->push($this->presentSchedule($virtual, true, $master->id));
                }
                $occurrence->addDays(7);
            }
        }

        $result = $result->sortBy('start_time')->values();

        return response()->json(['data' => $result]);
    }

    private function presentSchedule(Schedule $s, bool $isVirtual = false, ?int $seriesId = null): array
    {
        return [
            'id'                    => $isVirtual ? null : $s->id,
            'club_id'               => $s->club_id,
            'title'                 => $s->title,
            'description'           => $s->description,
            'instructor_id'         => $s->instructor_id,
            'instructor'            => optional($s->instructor)->name,
            'hall_id'               => $s->hall_id,
            'hall'                  => optional($s->hall)->name,
            'date'                  => $s->date instanceof \Carbon\Carbon ? $s->date->toDateString() : (string) $s->date,
            'start_time'            => substr($s->start_time, 0, 5),
            'duration'              => (int) $s->duration,
            'capacity'              => (int) $s->capacity,
            'booked_count'          => $isVirtual ? 0 : (int) $s->booked_count,
            'is_recurring'          => (bool) $s->is_recurring,
            'is_virtual'            => $isVirtual,
            'recurrence_source_id'  => $isVirtual ? $seriesId : $s->recurrence_source_id,
        ];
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

    /**
     * AJAX: сохранить правку одной конкретной недели повторяющейся серии
     * (клик по виртуальной, ещё не существующей в БД ячейке). Создаёт
     * отдельную запись-исключение — сама серия и другие недели не меняются.
     */
    public function storeOverride(Request $request)
    {
        $data = $this->validateSchedule($request);
        $data['recurrence_source_id'] = $request->validate(['recurrence_source_id' => 'required|exists:schedules,id'])['recurrence_source_id'];
        $data['is_recurring'] = false;
        $data['is_cancelled'] = false;

        $override = Schedule::updateOrCreate(
            ['recurrence_source_id' => $data['recurrence_source_id'], 'date' => $data['date']],
            $data
        );

        return response()->json(['message' => 'Занятие на эту неделю изменено', 'id' => $override->id]);
    }

    /**
     * AJAX: отменить одну конкретную неделю серии (без удаления самой серии
     * и без влияния на другие недели).
     */
    public function cancelOccurrence(Request $request)
    {
        $data = $request->validate([
            'recurrence_source_id' => 'required|exists:schedules,id',
            'date'                 => 'required|date',
        ]);

        $master = Schedule::findOrFail($data['recurrence_source_id']);

        Schedule::updateOrCreate(
            ['recurrence_source_id' => $master->id, 'date' => $data['date']],
            [
                'club_id'       => $master->club_id,
                'title'         => $master->title,
                'description'   => $master->description,
                'instructor_id' => $master->instructor_id,
                'hall_id'       => $master->hall_id,
                'start_time'    => $master->start_time,
                'duration'      => $master->duration,
                'capacity'      => $master->capacity,
                'booked_count'  => 0,
                'is_recurring'  => false,
                'is_cancelled'  => true,
            ]
        );

        return response()->json(['message' => 'Занятие на эту неделю отменено']);
    }

    /**
     * AJAX: скопировать все занятия текущей недели на следующую неделю
     * (та же дата+7 дней, тот же зал/тренер/время). Уже существующие в
     * следующей неделе занятия (совпадение клуб+зал+дата+время+название)
     * не дублируются — повторный клик безопасен.
     */
    public function copyWeek(Request $request)
    {
        $request->validate([
            'week_start' => 'required|date',
            'club_id'    => 'nullable|exists:clubs,id',
        ]);

        $sourceStart = Carbon::parse($request->week_start)->startOfDay();
        $sourceEnd = $sourceStart->copy()->addDays(6)->endOfDay();

        $schedules = Schedule::query()
            ->when($request->filled('club_id'), fn ($q) => $q->where('club_id', $request->club_id))
            ->whereBetween('date', [$sourceStart->toDateString(), $sourceEnd->toDateString()])
            ->get();

        $copied = 0;
        foreach ($schedules as $schedule) {
            $targetDate = Carbon::parse($schedule->date)->addDays(7)->toDateString();

            $exists = Schedule::query()
                ->where('club_id', $schedule->club_id)
                ->where('hall_id', $schedule->hall_id)
                ->where('date', $targetDate)
                ->where('start_time', $schedule->start_time)
                ->where('title', $schedule->title)
                ->exists();
            if ($exists) {
                continue;
            }

            Schedule::create([
                'club_id'       => $schedule->club_id,
                'title'         => $schedule->title,
                'description'   => $schedule->description,
                'instructor_id' => $schedule->instructor_id,
                'hall_id'       => $schedule->hall_id,
                'date'          => $targetDate,
                'start_time'    => $schedule->start_time,
                'duration'      => $schedule->duration,
                'capacity'      => $schedule->capacity,
                'booked_count'  => 0,
            ]);
            $copied++;
        }

        return response()->json([
            'message' => "Скопировано занятий: {$copied}",
            'copied'  => $copied,
            'skipped' => $schedules->count() - $copied,
        ]);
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
            'is_recurring'  => 'nullable|boolean',
        ]);
    }
}
