<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class News extends Model
{
    protected $fillable = [
        'title', 'body', 'video', 'has_video', 'tags', 'views'
    ];

    protected $casts = [
        'tags' => 'array',
        'has_video' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function images()
    {
        return $this->hasMany(NewsImage::class);
    }

    protected static function booted()
    {
        static::saving(function (self $news) {
            $news->has_video = !empty($news->video);
        });
    }

    public function getTagsAttribute($value)
    {
        return explode(',', $value);
    }

    public function setTagsAttribute($value)
    {
        $this->attributes['tags'] = is_array($value)
            ? implode(',', $value)
            : $value;
    }
}
