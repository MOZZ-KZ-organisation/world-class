<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Club extends Model
{
    protected $fillable = [
        'name',
        'address',
        'icon',
        'onec_uid',
        'phone',
        'weekdays_time',
        'holidays_time',
        'coords',
    ];

    protected $casts = [
        'coords' => 'array',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'club_user', 'club_id', 'user_id')
                    ->withTimestamps();
    }

    public function lockerPriceDocuments()
    {
        return $this->hasMany(
            LockerPriceDocument::class,
            'onec_club_uid', 
            'onec_uid'      
        );
    }
}