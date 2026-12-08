<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class DeleteBookCopyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('delete', $this->route('copy')) ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
