<?php

namespace App\Http\Requests\Inventory;

use App\Models\BookCopy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBookCopyRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->isMethod('post')) {
            return $this->user()?->can('create', BookCopy::class) ?? false;
        }

        return $this->user()?->can('update', $this->route('copy')) ?? false;
    }

    public function rules(): array
    {
        return [
            'accession_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('book_copies', 'accession_number')->ignore($this->route('copy')),
            ],
            'shelf_id' => ['nullable', 'integer', 'exists:shelves,id'],
            'condition_notes' => ['nullable', 'string', 'max:5000'],
            'acquired_at' => ['nullable', 'date'],
            'status' => $this->isMethod('post')
                ? ['prohibited']
                : ['sometimes', Rule::in(['available', 'damaged', 'lost', 'withdrawn'])],
        ];
    }
}
