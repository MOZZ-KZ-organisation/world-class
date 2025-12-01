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
}
