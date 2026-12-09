<?php

namespace App\Http\Requests\Circulation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CreateBorrowerLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('createLogin', $this->route('borrower')) ?? false;
    }

    public function rules(): array
    {
        return [
            'username' => [
                'required',
                'alpha_dash',
                'min:3',
                'max:64',
                Rule::unique('users', 'username'),
            ],
            'password' => ['required', 'confirmed', Password::min(12)],
        ];
    }
}
