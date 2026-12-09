<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveStaffAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $staff = $this->route('staff');

        if ($staff instanceof User) {
            return $this->user()?->can('updateStaff', $staff) ?? false;
        }

        return $this->user()?->can('create', User::class) ?? false;
    }

    public function rules(): array
    {
        $staff = $this->route('staff');

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:80',
                'alpha_dash:ascii',
                Rule::unique('users', 'username')->ignore($staff instanceof User ? $staff : null),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($staff instanceof User ? $staff : null),
            ],
            'password' => [
                Rule::requiredIf(! ($staff instanceof User)),
                'nullable',
                'string',
                'min:12',
                'confirmed',
                'different:username',
            ],
        ];
    }
}
