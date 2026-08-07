<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = ['club_id', 'title', 'body'];

    public function club()
    {
        return $this->belongsTo(Club::class);
    }
}