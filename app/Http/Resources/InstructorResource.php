<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InstructorResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'           => $this->id,
            'onec_uid'     => $this->onec_uid,
            'gym_uid'      => $this->gym_uid,
            'name'         => $this->name,
            'gender'       => $this->gender,
            'photo'        => $this->photo,
            'presentation' => $this->presentation ?? [],
        ];
    }
}