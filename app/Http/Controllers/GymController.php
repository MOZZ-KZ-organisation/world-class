<?php

namespace App\Http\Controllers;

use App\Http\Resources\GymResource;
use App\Models\Club;
use App\Services\OneCService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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
        // 1С при ошибке (например 403 accessDenied) возвращает объект
        // {"result": "...", "description": "..."}, а не список клубов.
        if (!is_array($items) || isset($items['result'])) {
            Log::error('1C gymList returned an error', ['response' => $items]);
            return response()->json(['message' => 'Сервис клубов временно недоступен'], 502);
        }
        $clubsMap = Club::pluck('id', 'onec_uid')->toArray();
        $collection = collect($items)->filter('is_array')->map(function ($item) use ($clubsMap) {
            $uid = $item['uid'] ?? null;
            $item['id'] = $clubsMap[$uid] ?? null; 
            return $item;
        });
        return GymResource::collection($collection);
    }
}