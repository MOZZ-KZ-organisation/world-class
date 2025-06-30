<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    protected $fillable = [
        'title', 'description', 'instructor_id', 'hall_id', 'date', 'start_time', 'duration',
    ];

    public function instructor()
    {
        return $this->belongsTo(Instructor::class);
    }

    public function hall()
    {
        return $this->belongsTo(Hall::class);
    }

    public function getWeekdayAttribute()
    {
        return Carbon::parse($this->date)->locale('ru')->isoFormat('dddd');
    }

    public function getEndTimeAttribute()
    {
        return Carbon::parse($this->start_time)->addMinutes($this->duration)->format('H:i');
    }
}
