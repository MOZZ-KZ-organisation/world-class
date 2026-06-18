<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GymResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'      => $this['id'] ?? null,
            'uid'     => $this['uid'] ?? null,
            'name'    => $this['name'] ?? null,
            'address' => $this['address'] ?? null,
            'photo'   => $this['photo'] ?? null,
        ];
    }
}
