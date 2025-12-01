<?php

namespace App\Http\Controllers;

use App\Http\Resources\InstructorResource;
use App\Models\Instructor;
use App\Services\OneCService;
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
}
