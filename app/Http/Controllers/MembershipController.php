<?php

namespace App\Http\Controllers;

use App\Http\Resources\CurrentMembershipResource;
use App\Http\Resources\MembershipDetailsResource;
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
                        'uid_description'   => $item['uidDescription'],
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

    public function detail(Request $request)
    {
        $membership = Membership::where('membership_uid', $request->membership_uid)
            ->first();
        if (!$membership) {
            return response()->json(['message' => 'Membership not found'], 404);
        }
        if (!is_null($membership->available) && !empty($membership->payment_schedule)) {
            return new MembershipDetailsResource($membership);
        }
        $payload = [
            'gymId'          => $membership->onec_gym_id,
            'uid'            => $request->membership_uid,
            'uidDescription' => $membership->uid_description,
        ];
        $data = $this->oneC->sendRequest('membershipPriceInfo', $payload);
        $membership->update([
            'available'                 => $data['available'] ?? true,
            'payment_schedule'          => $data['paymentSchedule'] ?? [],
        ]);
        return new MembershipDetailsResource($membership);
    }

    public function currentMembership(Request $request, OneCService $oneC)
    {
        $user = $request->user();
        if (!$user || !$user->one_c_token) {
            return response()->json([
                'message' => 'Пользователь не авторизован в 1С'
            ], 401);
        }
        $memberships = $oneC->membershipList($user->one_c_token);
        if (empty($memberships)) {
            return response()->json([
                'message' => 'Клубные карты не найдены'
            ], 404);
        }
        $current = collect($memberships)
            ->firstWhere('status', 'active') 
            ?? $memberships[0];
        return new CurrentMembershipResource($current);
    }
}
