<?php

namespace App\Http\Controllers;

use App\Http\Requests\JoinClubRequest;
use App\Http\Resources\ClubResource;
use App\Http\Resources\GymResource;
use App\Services\OneCService;
use App\Models\Club;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ClubController extends Controller
{
    public function index()
    {
        return ClubResource::collection(Club::all());
    }

    public function join(JoinClubRequest $request)
    {
        $userId = auth()->id();
        DB::table('club_user')->updateOrInsert(
            ['user_id' => $userId],
            [
                'onec_club_uid' => $request->onec_club_uid,
                'full_name' => $request->full_name,
                'phone'     => $request->phone,
            ]
        );
        return response()->json(['message' => 'Вы успешно присоединились к клубу']);
    }
	
    protected $oneC;

    public function __construct(OneCService $oneC)
    {
        $this->oneC = $oneC;
    }

    public function gymList(Request $request)
    {
        $authKey = $request->header('auth-key');
        if (!$authKey) {
            return response()->json(['message' => 'Auth key is required'], 401);
        }
        $clubs = Club::all();
        if ($clubs->count() === 0) {
            $payload = [
                "chain" => (int) env('ONEC_CHAIN_CODE', 261),
                "type" => "gym"
            ];
            $items = $this->oneC->sendRequest('gymList', $payload, $authKey);
            if (!is_array($items)) {
                return response()->json(['message' => 'Ошибка при получении списка клубов'], 400);
            }
            foreach ($items as $item) {
                Club::updateOrCreate(
                    ['onec_uid' => $item['gymId']],
                    [
                        'name'           => $item['name'] ?? '',
                        'address'        => $item['address'] ?? null,
                        'phone'          => $item['phone'] ?? null,
                        'weekdays_time'  => $item['weekdaysTime'] ?? null,
                        'holidays_time'  => $item['holidaysTime'] ?? null,
                        'icon'          => $item['photo'] ?? null,
                        'coords'         => $item['coords'] ?? null,
                    ]
                );
            }
            $clubs = Club::all();
        }
        return ClubResource::collection($clubs);
    }
}