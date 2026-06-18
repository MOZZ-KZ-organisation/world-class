<?php

namespace App\Http\Controllers;

use App\Http\Resources\GymResource;
use App\Models\Club;
use App\Services\OneCService;
use Illuminate\Http\Request;

class GymController extends Controller
{
    protected $oneC;

    public function __construct(OneCService $oneC)
    {
        $this->oneC = $oneC;
    }

    public function gymList(Request $request)
    {
        $payload = [
            "chain" => (int) env('ONEC_CHAIN_CODE', 261),
            "type" => "gym"
        ];
        $items = $this->oneC->sendRequest('gymList', $payload);
        if (!is_array($items)) {
            return response()->json(['message' => 'Ошибка при получении списка клубов'], 400);
        }
        $clubsMap = Club::pluck('id', 'onec_uid')->toArray();
        $collection = collect($items)->map(function ($item) use ($clubsMap) {
            $uid = $item['uid'] ?? null;
            $item['id'] = $clubsMap[$uid] ?? null; 
            return $item;
        });
        return GymResource::collection($collection);
    }
}