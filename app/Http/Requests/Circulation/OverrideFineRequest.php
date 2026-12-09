<?php

namespace App\Http\Requests\Circulation;

use Illuminate\Foundation\Http\FormRequest;

class OverrideFineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('overrideFine', $this->route('transaction')) ?? false;
    }

    public function rules(): array
    {
        return [
            'fine_amount' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
