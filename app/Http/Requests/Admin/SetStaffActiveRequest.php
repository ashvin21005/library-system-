<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class SetStaffActiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $staff = $this->route('staff');

        if (! $staff instanceof User) {
            return false;
        }

        $ability = $this->boolean('active') ? 'activateStaff' : 'deactivateStaff';

        return $this->user()?->can($ability, $staff) ?? false;
    }

    public function rules(): array
    {
        return [
            'active' => ['required', 'boolean'],
        ];
    }
}
