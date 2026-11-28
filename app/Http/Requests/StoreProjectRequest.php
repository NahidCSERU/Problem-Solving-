<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends ProjectRequest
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
            'members' => ['nullable', 'array', 'max:50'],
            'members.*.user_id' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')->where('is_active', true)],
            'members.*.role_name' => ['nullable', 'string', 'max:60'],
        ]);
    }

    /**
     * Get the validation messages for the attachments and members.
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
            'members.*.user_id.exists' => 'One of the selected employees is not an active account.',
            'members.*.user_id.distinct' => 'The same employee cannot be added twice.',
        ]);
    }
}
