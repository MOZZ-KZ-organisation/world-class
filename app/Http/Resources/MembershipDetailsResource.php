<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MembershipDetailsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'membership_uid'    => $this->membership_uid,
            'gym_uid'            => $this->onec_gym_id,
            'name'              => $this->name,
            'shortDescription'  => $this->short_description,
            'description'       => $this->description,
            'paymentType'       => $this->payment_type,
            'serviceQuantity'   => $this->service_quantity,
            'freezing'          => $this->freezing,
            'price'             => $this->price,
            'duration'          => $this->duration,
            'amount'            => $this->amount,
            'tagList'           => $this->tag_list,
            'available'                 => $this->available,
            'paymentSchedule'           => $this->payment_schedule,
        ];
    }
}
