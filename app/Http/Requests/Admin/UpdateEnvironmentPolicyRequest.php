<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEnvironmentPolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'required_approvals' => ['required', 'integer', 'min:1', 'max:10'],
            'require_two_person_for_critical' => ['nullable', 'boolean'],
            'require_break_glass' => ['nullable', 'boolean'],
        ];
    }
}
