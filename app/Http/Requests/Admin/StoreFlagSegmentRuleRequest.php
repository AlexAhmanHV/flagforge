<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreFlagSegmentRuleRequest extends FormRequest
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
        $isString = $this->route('flag')?->isString();

        return [
            'environment_id' => ['required', 'integer', 'exists:environments,id'],
            'segment_id' => ['required', 'integer', 'exists:segments,id'],
            'value' => [$isString ? 'prohibited' : 'required', 'boolean'],
            'string_value' => [$isString ? 'required' : 'prohibited', 'string', 'max:255'],
            'priority' => ['nullable', 'integer', 'between:0,1000'],
        ];
    }
}
