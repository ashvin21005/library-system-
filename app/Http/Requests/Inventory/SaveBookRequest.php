<?php

namespace App\Http\Requests\Inventory;

use App\Enums\GradeBand;
use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->isMethod('post')) {
            return $this->user()?->can('create', Book::class) ?? false;
        }

        return $this->user()?->can('update', $this->route('book')) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $isbn = $this->input('isbn');

        if (is_string($isbn)) {
            $isbn = str_replace('-', '', trim($isbn));
            $this->merge(['isbn' => $isbn === '' ? null : $isbn]);
        }
    }

    public function rules(): array
    {
        $gradeBands = array_map(
            static fn (GradeBand $gradeBand): string => $gradeBand->value,
            GradeBand::cases(),
        );

        return [
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'isbn' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9Xx]+$/',
                Rule::unique('books', 'isbn')->ignore($this->route('book')),
            ],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'grade_band' => ['required', Rule::in($gradeBands)],
            'publisher' => ['nullable', 'string', 'max:255'],
            'published_year' => ['nullable', 'integer', 'between:1000,9999'],
            'synopsis' => ['nullable', 'string', 'max:20000'],
            'is_featured' => ['sometimes', 'boolean'],
            'cover' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'extensions:jpg,jpeg,png,webp',
                'max:4096',
            ],
            'remove_cover' => ['sometimes', 'boolean'],
        ];
    }
}
