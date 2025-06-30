<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NewsResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'           => $this->id,
            'title'        => $this->title,
            'body'         => $this->body,
            'has_video'    => $this->has_video,
            'video'        => $this->video ? url(asset('storage/' . $this->video)) : null,
            'images'       => $this->images->map(fn($img) => url(asset('storage/' . $img->path))),
            'tags'         => $this->tags ?? [],
            'views'        => $this->views,
            'published_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
