<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFlagRuleRequest extends FormRequest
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
            'enabled' => ['required', 'boolean'],
            'rollout_percentage' => ['required', 'integer', 'between:0,100'],
            'conditions' => ['nullable', 'array'],
            'conditions.country' => ['nullable', 'string', 'max:16'],
            'conditions.device' => ['nullable', 'string', 'max:32'],
            'conditions.app_version_min' => ['nullable', 'string', 'max:32'],
            'conditions.app_version_max' => ['nullable', 'string', 'max:32'],
            'conditions.attributes' => ['nullable', 'array'],
        ];
    }
}
