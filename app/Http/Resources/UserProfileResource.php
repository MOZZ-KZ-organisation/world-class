<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class UserProfileResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'uid' => $this['uid'] ?? null,
            'phone' => $this['phone'] ?? null,
            'name' => trim(
                ($this['firstName'] ?? '') . ' ' . ($this['lastName'] ?? '')
            ),
            'email' => $this['email'] ?? null,
            'status' => $this['status'] ?? null,
            'birthday' => isset($this['birthday'])
                ? Carbon::parse($this['birthday'])->format('Y-m-d')
                : null,
            'photo' => $this['photo'] ?? null,
        ];
    }
}