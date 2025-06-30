<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'date'        => $this->date,
            'weekday'     => $this->weekday,
            'start_time'  => $this->start_time,
            'end_time'    => $this->end_time,
            'duration'    => $this->duration,
            'instructor'  => new InstructorResource($this->whenLoaded('instructor')),
            'hall'        => $this->hall->name
        ];
    }
}
