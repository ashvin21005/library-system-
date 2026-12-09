<?php

namespace App\Http\Requests\Circulation;

use App\Enums\BorrowerType;
use App\Models\Borrower;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBorrowerRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->isMethod('post')) {
            return $this->user()?->can('create', Borrower::class) ?? false;
        }

        return $this->user()?->can('update', $this->route('borrower')) ?? false;
    }

    public function rules(): array
    {
        $types = array_map(
            static fn (BorrowerType $type): string => $type->value,
            BorrowerType::cases(),
        );

        return [
            'borrower_no' => [
                'required',
                'string',
                'max:50',
                Rule::unique('borrowers', 'borrower_no')->ignore($this->route('borrower')),
            ],
            'type' => ['required', Rule::in($types)],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'grade_level' => [
                'exclude_unless:type,student',
                'required',
                'string',
                'max:50',
            ],
            'section' => ['exclude_unless:type,student', 'nullable', 'string', 'max:100'],
            'department' => [
                'exclude_unless:type,teacher',
                'required',
                'string',
                'max:120',
            ],
            'contact_info' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
