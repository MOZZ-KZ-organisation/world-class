<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JoinClubRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'onec_club_uid' => 'required|exists:clubs,onec_uid',
            'full_name' => 'required|string|max:255',
            'phone'     => 'required|string|max:30',
        ];
    }
}
