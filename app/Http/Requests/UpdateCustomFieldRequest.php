<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'field_label' => ['required', 'string', 'max:255'],
            'field_type' => ['required', 'string', Rule::in(['text', 'number', 'select', 'date', 'encrypted_password'])],
            'field_options' => ['nullable', 'string'],
            'is_required' => ['nullable', 'boolean'],
        ];
    }
}
