<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Support\HtmlSanitizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

abstract class ProjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitize the rich text description before validation runs.
     */
    protected function prepareForValidation(): void
    {
        $raw = $this->input('description');
        $clean = is_string($raw) ? HtmlSanitizer::clean($raw) : '';

        $this->merge([
            'description' => HtmlSanitizer::isBlank($clean) ? '' : $clean,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'project_category_id' => ['required', 'integer', $this->categoryRule()],
            'description' => ['required', 'string', 'max:20000'],
            'status' => ['required', Rule::in(array_keys(Project::STATUSES))],
            'start_date' => ['nullable', 'date'],
            'expected_end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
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
            'name.required' => 'The project name field is required.',
            'project_category_id.required' => 'Please choose a project category.',
            'project_category_id.exists' => 'Only an active category can be used for a project.',
            'description.required' => 'The project description field is required.',
            'status.required' => 'Please choose a project status.',
            'status.in' => 'Choose one of the available project statuses.',
            'expected_end_date.after_or_equal' => 'The expected end date must be on or after the start date.',
        ];
    }

    /**
     * The category must exist and be active.
     */
    protected function categoryRule(): Exists
    {
        return Rule::exists('project_categories', 'id')->where('is_active', true);
    }
}
