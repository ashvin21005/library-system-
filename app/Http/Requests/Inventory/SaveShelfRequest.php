<?php

namespace App\Http\Requests\Inventory;

use App\Models\Shelf;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveShelfRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->isMethod('post')) {
            return $this->user()?->can('create', Shelf::class) ?? false;
        }

        return $this->user()?->can('update', $this->route('shelf')) ?? false;
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('shelves', 'code')->ignore($this->route('shelf')),
            ],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
