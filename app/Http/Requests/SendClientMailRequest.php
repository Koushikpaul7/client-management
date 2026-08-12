<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendClientMailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email_subject' => ['required', 'string', 'max:255'],
            'message_body' => ['required', 'string'],
        ];
    }
}
