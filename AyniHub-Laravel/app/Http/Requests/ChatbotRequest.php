<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;


class ChatbotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el asistente es público
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:1', 'max:200'],
            'lang'    => ['nullable', 'in:es,qu'],
        ];
    }
}
