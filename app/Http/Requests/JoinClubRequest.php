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
            'club_id' => 'required|exists:clubs,id',
            'full_name' => 'required|string|max:255',
            'phone'     => 'required|string|max:30',
        ];
    }
}
