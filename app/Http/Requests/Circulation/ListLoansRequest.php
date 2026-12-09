<?php

namespace App\Http\Requests\Circulation;

use App\Models\BorrowTransaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListLoansRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', BorrowTransaction::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'filter' => ['nullable', Rule::in(['open', 'overdue', 'due_today', 'returned', 'lost', 'all'])],
        ];
    }
}
