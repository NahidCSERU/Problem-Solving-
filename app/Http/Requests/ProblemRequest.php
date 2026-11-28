<?php

namespace App\Http\Requests;

use App\Support\HtmlSanitizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class ProblemRequest extends FormRequest
{
    /**
     * The rules shared by every description and solution media upload.
     *
     * @var array<int, string>
     */
    public const MEDIA_RULES = ['file', 'mimes:jpg,jpeg,png,webp,gif,mp4,webm,ogv,mov', 'max:51200'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitize the rich text fields before validation runs.
     */
    protected function prepareForValidation(): void
    {
        $content = [];

        foreach (['description', 'solution'] as $field) {
            $raw = $this->input($field);
            $clean = is_string($raw) ? HtmlSanitizer::clean($raw) : '';

            $content[$field] = HtmlSanitizer::isBlank($clean) ? '' : $clean;
        }

        $this->merge($content);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')],
            'description' => ['required', 'string', 'max:20000'],
            'description_media' => ['nullable', 'array', 'max:5'],
            'description_media.*' => self::MEDIA_RULES,
            'image' => $this->imageRules(),
            'solution' => ['required', 'string', 'max:20000'],
            'solution_media' => ['nullable', 'array', 'max:5'],
            'solution_media.*' => self::MEDIA_RULES,
        ];
    }

    /**
     * Get the validation rules for the uploaded image.
     *
     * @return array<int, string>
     */
    abstract protected function imageRules(): array;

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'The problem title field is required.',
            'description.required' => 'The problem description field is required.',
            'solution.required' => 'The solution description field is required.',
            'image.required' => 'Please upload an image for the problem.',
            'image.image' => 'The uploaded file must be a valid image.',
            'image.mimes' => 'The image must be a JPG, JPEG, PNG, or WebP file.',
            'image.max' => 'The image may not be larger than 2 MB.',
            'description_media.max' => 'You may attach at most 5 files to the problem description.',
            'description_media.*.mimes' => 'Each description attachment must be an image (JPG, PNG, WebP, GIF) or a video (MP4, WebM, OGG, MOV).',
            'description_media.*.max' => 'Each description attachment may not be larger than 50 MB.',
            'description_media.*.uploaded' => 'A description attachment could not be uploaded. Check the server upload limits.',
            'solution_media.max' => 'You may attach at most 5 files to the solution.',
            'solution_media.*.mimes' => 'Each solution attachment must be an image (JPG, PNG, WebP, GIF) or a video (MP4, WebM, OGG, MOV).',
            'solution_media.*.max' => 'Each solution attachment may not be larger than 50 MB.',
            'solution_media.*.uploaded' => 'A solution attachment could not be uploaded. Check the server upload limits.',
        ];
    }
}
