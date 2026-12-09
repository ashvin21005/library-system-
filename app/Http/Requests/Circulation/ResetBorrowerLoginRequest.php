<?php

namespace App\Http\Requests\Circulation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetBorrowerLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('resetLogin', $this->route('borrower')) ?? false;
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'confirmed', Password::min(12)],
        ];
    }
}
