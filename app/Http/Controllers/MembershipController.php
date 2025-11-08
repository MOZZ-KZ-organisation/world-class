<?php

namespace App\Http\Controllers;

use App\Http\Resources\MembershipResource;
use App\Models\Membership;
use App\Services\OneCService;
use Illuminate\Http\Request;

class MembershipController extends Controller
{
    protected $oneC;

    public function __construct(OneCService $oneC)
    {
        $this->oneC = $oneC;
    }

    public function index(Request $request)
    {
        $gymId = $request->input('gym_id');
        $memberships = Membership::where('onec_gym_id', $gymId)->get();
        if ($memberships->isEmpty()) {
            $payload = [
                'gymId' => $gymId,
                'customerType' => 'self'
            ];
            $items = $this->oneC->sendRequest('membershipPriceList', $payload);
            if (!is_array($items)) {
                return response()->json(['message' => 'Ошибка при получении абонементов из 1С'], 400);
            }
            foreach ($items as $item) {
                Membership::updateOrCreate(
                    ['membership_uid' => $item['uid']],
                    [
                        'onec_gym_id'       => $gymId,
                        'name'              => $item['name'] ?? 'Без имени',
                        'short_description' => $item['shortDescription'] ?? null,
                        'description'       => $item['description'] ?? null,
                        'payment_type'      => $item['paymentType'] ?? null,
                        'service_quantity'  => $item['serviceQuantity'] ?? null,
                        'freezing'          => $item['freezing'] ?? null,
                        'price'             => $item['price'] ?? 0,
                        'duration'          => $item['duration'] ?? null,
                        'amount'            => $item['amount'] ?? 0,
                        'tag_list'          => $item['tagList'] ?? [],
                    ]
                );
            }
            $memberships = Membership::where('onec_gym_id', $gymId)->get();
        }
        return MembershipResource::collection($memberships);
    }
}
