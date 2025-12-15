<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LockerPriceDocument extends Model
{
    protected $fillable = [
        'onec_club_uid',
        'file_path',
    ];

    public function club()
    {
        return $this->belongsTo(
            Club::class,
            'onec_club_uid',
            'onec_uid'     
        );
    }
}