<?php

namespace App\Http\Resources;

use App\Models\Club;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CurrentMembershipResource extends JsonResource
{
    public function toArray($request)
    {
        $gymUid = $this['gymList'][0]['uid'] ?? null;

        return [
            'id' => $this['uid'],
            // 'code' => $this['code'],
            'name' => $this['name'],
            'status' => $this['status'],
            'payment_status' => $this['paymentStatus'],
            'start_date' => Carbon::parse($this['startDate'])->format('d.m.Y'),
            'end_date'   => Carbon::parse($this['endDate'])->format('d.m.Y'),
            'visits' => $this['serviceQuantity'],
            'freeze_days' => $this['freezing'],
            'can_freeze' => $this['canPurchaseFreezing'],
            'gym' => $this['gymList'][0]['name'] ?? null,
            'gym_uid' => $gymUid,
            // Локальный id клуба (Club::id) — чтобы фронт мог сразу передать
            // его как club_id в /api/schedules, без похода в /api/gyms.
            'club_id' => $gymUid ? Club::where('onec_uid', $gymUid)->value('id') : null,
            'owner' => [
                'name' => $this['owner']['name'] ?? null,
            ],
        ];
    }
}