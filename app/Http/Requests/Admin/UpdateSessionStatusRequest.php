<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSessionStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'current_step' => ['nullable', 'string', 'max:80'],
            'status' => ['required', 'string', 'in:active,idle,completed,closed'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}

