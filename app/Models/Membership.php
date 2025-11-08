<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    protected $fillable = [
        'membership_uid',
        'uid_description',
        'onec_gym_id',
        'name',
        'short_description',
        'description',
        'payment_type',
        'service_quantity',
        'freezing',
        'price',
        'duration',
        'amount',
        'tag_list',
        'available',
        'payment_schedule',
    ];

    protected $casts = [
        'tag_list' => 'array',
    ];

    public function club()
    {
        return $this->belongsTo(Club::class, 'onec_gym_id', 'onec_uid');
    }
}
