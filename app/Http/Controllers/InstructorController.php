<?php

namespace App\Http\Controllers;

use App\Http\Resources\InstructorResource;
use App\Models\Instructor;
use App\Services\OneCService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class InstructorController extends Controller
{
    protected $oneC;

    public function __construct(OneCService $oneC)
    {
        $this->oneC = $oneC;
    }

    public function index(Request $request)
    {
        $gymUid = $request->input('gym_id');
        $instructors = Instructor::where('gym_uid', $gymUid)->get();
        if ($instructors->isEmpty()) {
            $payload = [
                'uid' => $gymUid
            ];
            $items = $this->oneC->sendRequest('employeeList', $payload);
            if (!is_array($items)) {
                return response()->json(['message' => 'Ошибка при запросе тренеров из 1С'], 400);
            }
            foreach ($items as $item) {
                Instructor::updateOrCreate(
                    ['onec_uid' => $item['uid']],
                    [
                        'gym_uid'        => $gymUid,
                        'name'           => $item['firstName'] . ' ' . $item['lastName'],
                        'gender'         => $item['gender'] ?? null,
                        'photo'          => $item['photo'] ?? null,
                        'presentation'   => $item['presentation'] ?? []
                    ]
                );
            }
            $instructors = Instructor::where('gym_uid', $gymUid)->get();
        }
        return InstructorResource::collection($instructors);
    }

    public function show(Instructor $instructor)
    {
        return new InstructorResource($instructor);
    }

    public function schedule(Request $request, string $uid)
    {
        $gymId = $request->query('gym_id');
        if (!$gymId) {
            return response()->json(['message' => 'Параметр gym_id обязателен'], 422);
        }
        $startDate = $request->query('start_date', Carbon::today()->toDateString());
        $endDate   = $request->query('end_date',   Carbon::today()->addDays(6)->toDateString());
        $items = $this->oneC->gymSchedule(
            [$gymId],
            $startDate,
            $endDate,
            ['employeeId' => $uid]
        );
        if (!is_array($items)) {
            return response()->json(['message' => 'Ошибка при получении расписания из 1С'], 502);
        }
        $lessons = array_map([$this, 'formatLesson'], array_values($items));
        usort($lessons, fn($a, $b) => strcmp($a['date'] . $a['start_time'], $b['date'] . $b['start_time']));
        return response()->json([
            'data' => $lessons,
            'meta' => [
                'instructor_uid' => $uid,
                'gym_id'         => $gymId,
                'start_date'     => $startDate,
                'end_date'       => $endDate,
                'total'          => count($lessons),
            ],
        ]);
    }

    private function formatLesson(array $item): array
    {
        $startCarbon = Carbon::parse($item['date'] ?? '');
        $duration    = (int) ($item['duration'] ?? 0);
        $endCarbon   = $startCarbon->copy()->addMinutes($duration);
        $employee    = $item['employee'] ?? [];
        $service     = $item['service']  ?? [];
        $room        = $item['room']     ?? [];
        return [
            'doc_id'           => $item['docId'] ?? null,
            'date'             => $startCarbon->toDateString(),
            'start_time'       => $startCarbon->format('H:i'),
            'end_time'         => $endCarbon->format('H:i'),
            'duration'         => $duration,
            'duration_label'   => $duration . ' м.',
            'title'            => $service['name']             ?? '',
            'description'      => $service['shortDescription'] ?? null,
            'photo'            => $service['photo']            ?? null,
            'hall'             => $room['name']                ?? null,
            'recorded'         => $item['recorded']            ?? false,
            'can_record'       => $item['canRecord']           ?? false,
            'can_cancel'       => $item['canCancel']           ?? false,
            'available_places' => $item['availablePlaces']     ?? null,
        ];
    }
}
