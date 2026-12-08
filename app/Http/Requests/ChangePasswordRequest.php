<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<Password|string>>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'confirmed', Password::min(12)],
        ];
    }
}
