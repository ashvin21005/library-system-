<?php

namespace App\Http\Requests\Circulation;

use App\Models\BorrowTransaction;
use Illuminate\Foundation\Http\FormRequest;

class SearchCirculationDeskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', BorrowTransaction::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'borrower_search' => ['nullable', 'string', 'max:100'],
            'accession_number' => ['nullable', 'string', 'max:100'],
        ];
    }
}
