<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InstructorResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'photo'       => $this->photo ? url(asset('storage/' . $this->photo)) : null,
            'position'    => $this->position,
            'description' => $this->description,
        ];
    }
}
