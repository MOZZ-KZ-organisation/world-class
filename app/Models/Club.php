<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Club extends Model
{
    protected $fillable = ['name', 'city', 'address', 'icon'];

    public function users()
    {
        return $this->belongsToMany(User::class, 'club_user', 'club_id', 'user_id')
                    ->withTimestamps();
    }
}