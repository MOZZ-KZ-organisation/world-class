<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class GymResource extends JsonResource
{
    public function toArray($request)
    {
        return [
			'gymId'        => $this['gymId'] ?? '',
            'name'         => $this['name'] ?? '',
            'address'      => $this['address'] ?? '',
            'phone'        => $this['phone'] ?? '',
            'weekdaysTime' => $this['weekdaysTime'] ?? '',
            'holidaysTime' => $this['holidaysTime'] ?? '',
            'photo'        => $this['photo'] ?? '',
            'coords'       => $this['coords'] ?? null,
        ];
    }
}
