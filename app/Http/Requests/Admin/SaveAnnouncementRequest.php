<?php

namespace App\Http\Requests\Admin;

use App\Models\Announcement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->isMethod('post')) {
            return $this->user()?->can('create', Announcement::class) ?? false;
        }

        return $this->user()?->can('update', $this->route('announcement')) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'type' => ['required', Rule::in(['announcement', 'event'])],
            'event_date' => ['nullable', 'required_if:type,event', 'date'],
            'is_published' => ['required', 'boolean'],
        ];
    }
}
