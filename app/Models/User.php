<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends \TCG\Voyager\Models\User
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = [
        'uid',          
        'name',
        'email',
        'phone',        
        'status',       
		'birthday',
        'photo',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
			'birthday' => 'date',
            'password' => 'hashed',
        ];
    }

    public function club()
    {
        return $this->belongsToMany(
            Club::class,
            'club_user',
            'user_id',
            'club_id'
        )->withTimestamps()->limit(1);
    }
}
