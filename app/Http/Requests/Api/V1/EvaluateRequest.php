<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class EvaluateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'environment' => ['required', 'string', 'in:dev,staging,prod'],
            'user' => ['required', 'array'],
            'user.key' => ['required', 'string', 'max:255'],
            'user.context' => ['nullable', 'array'],
            'user.context.country' => ['nullable', 'string', 'max:16'],
            'user.context.device' => ['nullable', 'string', 'max:32'],
            'user.context.app_version' => ['nullable', 'string', 'max:32'],
            'user.context.attributes' => ['nullable', 'array'],
            'flags' => ['required', 'array', 'min:1'],
            'flags.*' => ['required', 'string', 'max:255'],
        ];
    }
}
