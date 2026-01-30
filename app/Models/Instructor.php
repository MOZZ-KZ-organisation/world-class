<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Instructor extends Model
{
    protected $fillable = [
        'onec_uid',
        'gym_uid',
        'name',
        'photo',
        'gender',
        'presentation',
    ];

    protected $casts = [
        'presentation' => 'array',
    ];

    public function getPresentationAttribute($value)
    {
        if (is_string($value)) {
            return json_encode(
                json_decode($value, true),
                JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
            );
        }
        return $value;
    }
}
