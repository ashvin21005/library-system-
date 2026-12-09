<?php

namespace App\Http\Requests\Circulation;

use App\Models\Borrower;
use Illuminate\Foundation\Http\FormRequest;

class SearchBorrowersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Borrower::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }
}
