<?php

namespace App\Http\Requests\Circulation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('transaction')) ?? false;
    }

    public function rules(): array
    {
        return [
            'condition' => ['required', Rule::in(['good', 'damaged'])],
            'condition_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
