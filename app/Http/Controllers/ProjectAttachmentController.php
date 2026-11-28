<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsToXhr;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Support\AttachmentStream;
use App\Support\ProjectAttachmentStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectAttachmentController extends Controller
{
    use RespondsToXhr;

    /**
     * Upload one or more attachments for the project.
     */
    public function store(Request $request, Project $project): RedirectResponse|JsonResponse
    {
        abort_unless(
            $project->canBeViewedBy($request->user()),
            403,
            'You do not have access to this project.'
        );

        $request->validate([
            'attachments' => ['required', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif,pdf,mp4,webm,ogv,mov', 'max:51200'],
        ], [
            'attachments.required' => 'Choose at least one image, video or PDF to upload.',
            'attachments.max' => 'You may upload at most 10 attachments at once.',
            'attachments.*.mimes' => 'Each attachment must be an image, a video (MP4, WebM, OGG, MOV) or a PDF.',
            'attachments.*.max' => 'Each attachment may not be larger than 50 MB.',
        ]);

        $stored = 0;

        foreach ((array) $request->file('attachments', []) as $file) {
            $attachment = ProjectAttachmentStore::store($project, $file, $request->user());

            $project->recordActivity(
                'attachment_uploaded',
                'Attachment "'.$attachment->original_name.'" uploaded',
                ['attachment' => $attachment->original_name]
            );

            $stored++;
        }

        return $this->redirectWithSuccess(
            $request,
            route('projects.show', $project),
            $stored.' '.Str::plural('attachment', $stored).' uploaded.'
        );
    }

    /**
     * Stream an attachment inline, with range support for video playback.
     */
    public function stream(Request $request, Project $project, ProjectAttachment $attachment): BinaryFileResponse
    {
        abort_unless(
            $project->canBeViewedBy($request->user()),
            403,
            'You do not have access to this project.'
        );

        abort_unless($attachment->project_id === $project->getKey(), 404);

        return AttachmentStream::response($attachment->path, $attachment->mime_type);
    }

    /**
     * Delete an attachment and its stored file.
     */
    public function destroy(Request $request, Project $project, ProjectAttachment $attachment): RedirectResponse
    {
        abort_unless(
            $project->canBeViewedBy($request->user()),
            403,
            'You do not have access to this project.'
        );

        abort_unless($attachment->project_id === $project->getKey(), 404);

        $name = $attachment->original_name;

        ProjectAttachmentStore::delete($attachment);

        $project->recordActivity('attachment_deleted', 'Attachment "'.$name.'" deleted', ['attachment' => $name]);

        return back()->with('success', 'The attachment was deleted.');
    }
}
