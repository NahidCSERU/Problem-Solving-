<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProjectMemberRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'project_role_id' => ['nullable', 'integer'],
            'role_name' => ['nullable', 'string', 'max:60'],
        ];
    }

    /**
     * Require either an existing project role or the name of a new one.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $hasRole = $this->filled('project_role_id');
            $hasName = trim((string) $this->input('role_name')) !== '';

            if (! $hasRole && ! $hasName) {
                $validator->errors()->add('project_role_id', 'Choose an existing project role or name a new one.');
            }
        });
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'Please choose an employee to assign.',
            'user_id.exists' => 'The selected employee must be an active account.',
        ];
    }
}
