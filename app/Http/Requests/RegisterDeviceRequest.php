<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'deviceModel' => 'required|string',
            'deviceToken' => 'required|string',
            'systemType' => 'required|string',
            'systemVersion' => 'required|string',
            'timeStamp' => 'required|integer'
        ];
    }
}
