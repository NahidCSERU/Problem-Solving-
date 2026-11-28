<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PermissionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->hasPermission('roles.manage');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9_]+(\.[a-z0-9_]+)+$/',
                Rule::unique('permissions', 'name')->ignore($this->route('permission')?->getKey()),
            ],
            'label' => ['required', 'string', 'max:255'],
            'group' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Use a dotted key such as problems.archive (lowercase letters, numbers, dots and underscores).',
        ];
    }
}
