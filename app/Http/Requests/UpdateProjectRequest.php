<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class UpdateProjectRequest extends ProjectRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif,pdf,mp4,webm,ogv,mov', 'max:51200'],
        ]);
    }

    /**
     * Get the validation messages for the attachments.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'attachments.array' => 'The attachments must be uploaded as a list of files.',
            'attachments.max' => 'You may upload at most 10 attachments at once.',
            'attachments.*.mimes' => 'Each attachment must be an image, a video (MP4, WebM, OGG, MOV) or a PDF.',
            'attachments.*.max' => 'Each attachment may not be larger than 50 MB.',
        ]);
    }

    /**
     * A project keeps its category even after that category is deactivated.
     */
    protected function categoryRule(): Exists
    {
        $project = $this->route('project');
        $currentCategory = $project instanceof Project ? $project->project_category_id : null;

        return Rule::exists('project_categories', 'id')->where(function ($query) use ($currentCategory) {
            $query->where('is_active', true);

            if ($currentCategory !== null) {
                $query->orWhere('id', $currentCategory);
            }
        });
    }
}
