<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class RecordSessionStateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'session_uuid' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9\-_]+$/'],
            'identifier' => ['required', 'string', 'max:120'],
            'current_step' => ['required', 'string', 'max:80'],
            'status' => ['nullable', 'string', 'in:active,idle,completed,closed'],
            'metadata' => ['nullable', 'array'],
            'channel' => ['nullable', 'string', 'max:40', 'regex:/^[a-zA-Z0-9_\-]+$/'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json(['message' => 'ojo con eso'], 422)
        );
    }
}

