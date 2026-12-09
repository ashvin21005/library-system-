<?php

namespace App\Http\Requests\Circulation;

use App\Models\BorrowTransaction;
use Illuminate\Foundation\Http\FormRequest;

class IssueLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', BorrowTransaction::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'borrower_id' => ['required', 'integer', 'exists:borrowers,id'],
            'accession_number' => ['required', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
