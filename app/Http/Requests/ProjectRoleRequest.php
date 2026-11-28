<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\ProjectRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRoleRequest extends FormRequest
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
        $project = $this->route('project');
        $role = $this->route('role');
        $projectId = $project instanceof Project ? $project->getKey() : null;
        $ignore = $role instanceof ProjectRole ? $role->getKey() : null;

        return [
            'name' => [
                'required', 'string', 'max:60',
                Rule::unique('project_roles', 'name')
                    ->where(fn ($query) => $query->where('project_id', $projectId))
                    ->ignore($ignore),
            ],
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
            'name.required' => 'The role name field is required.',
            'name.unique' => 'This project already has a role with that name.',
        ];
    }
}
