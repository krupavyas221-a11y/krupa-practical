<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'skill_required' => ['required', 'string', 'exists:skills,name'],
        ];
    }

    public function messages(): array
    {
        return [
            'skill_required.exists' => 'The specified skill does not exist.',
        ];
    }
}
