<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ClubResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'gym_uid'        => $this->onec_uid,
            'name'           => $this->name,
            'address'        => $this->address,
            'phone'          => $this->phone,
            'weekdays_time'  => $this->weekdays_time,
            'holidays_time'  => $this->holidays_time,
            'icon'           => $this->icon,
            'coords'         => $this->coords, 
        ];
    }
}
