<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'uid_1c'    => $this->uid_1c,
            'name'      => $this->name,
            'email'     => $this->email,
            'avatar'    => $this->avatar,
        ];
    }
}
