<?php

namespace App\Http\Controllers;

use App\Services\OneCService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ScheduleController extends Controller
{
    protected OneCService $oneC;

    public function __construct(OneCService $oneC)
    {
        $this->oneC = $oneC;
    }

    public function index(Request $request)
    {
        $gymId = $request->query('gym_id');
        if (!$gymId) {
            return response()->json(['message' => 'Параметр gym_id обязателен'], 422);
        }
        if ($request->query('date')) {
            $startDate = $request->query('date');
            $endDate   = $request->query('date');
        } else {
            $startDate = $request->query('start_date', Carbon::today()->toDateString());
            $endDate   = $request->query('end_date',   Carbon::today()->addDays(6)->toDateString());
        }
        $filters = [];
        if ($request->query('employee_id')) {
            $filters['employeeId'] = $request->query('employee_id');
        }
        if ($request->query('service_id')) {
            $filters['serviceDescriptionId'] = $request->query('service_id');
        }
        $items = $this->oneC->gymSchedule([$gymId], $startDate, $endDate, $filters);
        if (!is_array($items)) {
            Log::error('gymSchedule returned non-array', ['gymId' => $gymId, 'response' => $items]);
            return response()->json(['message' => 'Ошибка при получении расписания из 1С'], 502);
        }
        $query = $request->query('query');
        if ($query) {
            $items = array_filter($items, function ($item) use ($query) {
                return stripos($item['service']['name'] ?? '', $query) !== false;
            });
        }
        $grouped = $this->formatAndGroup($items);
        return response()->json([
            'data' => $grouped,
            'meta' => [
                'start_date' => $startDate,
                'end_date'   => $endDate,
                'gym_id'     => $gymId,
                'total'      => count($items),
            ],
        ]);
    }

    public function show(Request $request, string $docId)
    {
        $gymId = $request->query('gym_id');
        $date  = $request->query('date', Carbon::today()->toDateString());
        if (!$gymId) {
            return response()->json(['message' => 'Параметр gym_id обязателен'], 422);
        }
        $startDate = Carbon::parse($date)->subDay()->toDateString();
        $endDate   = Carbon::parse($date)->addDay()->toDateString();
        $items = $this->oneC->gymSchedule([$gymId], $startDate, $endDate);
        if (!is_array($items)) {
            return response()->json(['message' => 'Ошибка при получении данных из 1С'], 502);
        }
        $lesson = null;
        foreach ($items as $item) {
            if (($item['docId'] ?? null) === $docId) {
                $lesson = $item;
                break;
            }
        }
        if (!$lesson) {
            return response()->json(['message' => 'Занятие не найдено'], 404);
        }
        return response()->json([
            'data' => $this->formatLesson($lesson),
        ]);
    }

    /**
     * POST /schedules/book
     * Запись или отмена записи на занятие
     *
     * Body: { doc_id: string, type: 'reserve'|'cancel' }
     * Auth: Bearer token (sanctum)
     */
    public function book(Request $request)
    {
        $request->validate([
            'doc_id' => 'required|string',
            'type'   => 'required|in:reserve,cancel',
        ]);

        /** @var \App\Models\User $user */
        $user = $request->user();

        if (!$user || !$user->onec_token) {
            return response()->json(['message' => 'Необходима авторизация'], 401);
        }

        $result = $this->oneC->scheduleRegistration(
            $request->input('doc_id'),
            $request->input('type'),
            $user->onec_token
        );

        if (!is_array($result)) {
            return response()->json(['message' => 'Ошибка при обращении к 1С'], 502);
        }

        // 1С возвращает pageType: 'activity' (успех) или 'payment' (нужна оплата)
        $pageType = $result['pageType'] ?? null;
        $success  = in_array($pageType, ['activity', 'payment']);

        return response()->json([
            'success'   => $success,
            'page_type' => $pageType,
            'type'      => $request->input('type'),
            'message'   => $request->input('type') === 'reserve'
                ? ($success ? 'Вы успешно записаны' : 'Не удалось записаться')
                : ($success ? 'Ваша запись удалена' : 'Не удалось отменить запись'),
            'raw' => $result,
        ]);
    }

    // -------------------------------------------------------
    //  Приватные методы форматирования
    // -------------------------------------------------------

    /**
     * Группируем список занятий по датам
     * Возвращаем массив: [ { date, date_label, weekday, lessons: [...] }, ... ]
     */
    private function formatAndGroup(array $items): array
    {
        $grouped = [];
        foreach ($items as $item) {
            $lesson    = $this->formatLesson($item);
            $dateKey   = $lesson['date']; // YYYY-MM-DD
            if (!isset($grouped[$dateKey])) {
                $carbon = Carbon::parse($dateKey)->locale('ru');
                $grouped[$dateKey] = [
                    'date'       => $dateKey,
                    'date_label' => $carbon->isoFormat('dddd, DD MMMM'), // пятница, 04 апреля
                    'weekday'    => $carbon->isoFormat('dd'),             // Пт
                    'day'        => $carbon->day,
                    'month'      => $carbon->isoFormat('MMM'),
                    'lessons'    => [],
                ];
            }
            $grouped[$dateKey]['lessons'][] = $lesson;
        }

        // Сортируем по дате
        ksort($grouped);

        // Сортируем занятия внутри каждого дня по времени начала
        foreach ($grouped as &$day) {
            usort($day['lessons'], fn($a, $b) => strcmp($a['start_time'], $b['start_time']));
        }

        return array_values($grouped);
    }

    /**
     * Форматируем одно занятие из ответа 1С в структуру для мобилки
     */
    private function formatLesson(array $item): array
    {
        // date из 1С приходит в формате '2025-04-04T09:00:00' или '2025-04-04 09:00:00'
        $startCarbon = Carbon::parse($item['date'] ?? '');
        $duration    = (int) ($item['duration'] ?? 0);
        $endCarbon   = $startCarbon->copy()->addMinutes($duration);

        $employee = $item['employee'] ?? [];
        $service  = $item['service']  ?? [];
        $room     = $item['room']     ?? [];

        $instructorName = trim(
            ($employee['firstName'] ?? '') . ' ' . ($employee['lastName'] ?? '')
        );

        return [
            'doc_id'          => $item['docId'] ?? null,
            'date'            => $startCarbon->toDateString(),          // 2025-04-04
            'start_time'      => $startCarbon->format('H:i'),           // 09:00
            'end_time'        => $endCarbon->format('H:i'),             // 09:45
            'duration'        => $duration,                             // 45 (минуты)
            'duration_label'  => $duration . ' м.',                    // "45 м."

            // Занятие
            'title'           => $service['name'] ?? '',
            'description'     => $service['shortDescription'] ?? null,
            'photo'           => $service['photo'] ?? null,
            'tags'            => $service['tagList'] ?? [],

            // Зал
            'hall'            => $room['name'] ?? null,
            'hall_uid'        => $room['uid']  ?? null,

            // Инструктор
            'instructor' => [
                'uid'    => $employee['uid']       ?? null,
                'name'   => $instructorName ?: null,
                'photo'  => $employee['photo']     ?? null,
            ],

            // Запись
            'is_pre_booked'    => $item['isPreBooked']    ?? false,
            'is_pre_paid'      => $item['isPrePaid']      ?? false,
            'recorded'         => $item['recorded']       ?? false,
            'can_record'       => $item['canRecord']      ?? false,
            'can_cancel'       => $item['canCancel']      ?? false,
            'available_places' => $item['availablePlaces'] ?? null,
            'only_members'     => $item['onlyMembers']    ?? false,

            // Доп. поля
            'price'            => $item['price']          ?? 0,
            'gym' => [
                'uid'  => $item['gym']['uid']  ?? null,
                'name' => $item['gym']['name'] ?? null,
            ],
        ];
    }
}
