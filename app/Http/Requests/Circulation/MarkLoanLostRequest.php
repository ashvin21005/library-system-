<?php

namespace App\Http\Requests\Circulation;

use Illuminate\Foundation\Http\FormRequest;

class MarkLoanLostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('markLost', $this->route('transaction')) ?? false;
    }

    public function rules(): array
    {
        return [
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
