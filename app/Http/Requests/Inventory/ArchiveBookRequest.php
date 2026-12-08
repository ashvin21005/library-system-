<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class ArchiveBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('archive', $this->route('book')) ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
