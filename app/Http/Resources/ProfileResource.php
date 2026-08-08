<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this['profile'];
        $user    = $this['user'];
        $fullName = trim(implode(' ', array_filter([
            $profile['lastName']   ?? null,
            $profile['firstName']  ?? null,
            $profile['secondName'] ?? null,
        ])));
        return [
            'full_name' => $fullName,
            'phone'     => $profile['phone'] ?? null,
            'email'     => $profile['email'] ?? null,
            'photo'     => !empty($profile['photo'])
                ? $profile['photo']
                : url(Storage::url($user->avatar)),
            'club_id'   => $user->club_id,
            'club'      => optional($user->club)->name,
        ];
    }
}