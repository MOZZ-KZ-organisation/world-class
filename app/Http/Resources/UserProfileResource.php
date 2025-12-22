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
            'uid' => $this->uid,
            'phone' => $this->phone,
            'name' => trim($this['firstName'].' '.$this['lastName']),
            'email' => $this->email,
            'status' => $this->status,
            'birthday' => Carbon::parse($this->birthday)->format('Y-m-d'),
            'photo' => $this->photo,
        ];
    }
}