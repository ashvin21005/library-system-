<?php

namespace App\Http\Requests\Public;

use App\Enums\GradeBand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $gradeBands = array_map(
            static fn (GradeBand $gradeBand): string => $gradeBand->value,
            GradeBand::cases(),
        );

        return [
            'q' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'grade_band' => ['nullable', Rule::in($gradeBands)],
            'availability' => ['nullable', Rule::in(['all', 'available'])],
            'sort' => ['nullable', Rule::in(['title', 'author', 'newest', 'availability'])],
        ];
    }

    protected function prepareForValidation(): void
    {
        $search = $this->input('q');

        if (is_string($search)) {
            $this->merge(['q' => trim($search)]);
        }
    }
}
