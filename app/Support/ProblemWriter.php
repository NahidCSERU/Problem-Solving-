<?php

namespace App\Support;

use App\Models\Problem;
use App\Models\ProblemAttachment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProblemWriter
{
    /**
     * Create a problem with its cover image and the media of each section.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, array<int, UploadedFile>>  $media
     */
    public function create(
        array $data,
        ?Project $project,
        User $user,
        ?UploadedFile $image,
        array $media = []
    ): Problem {
        $problem = Problem::create([
            'title' => $data['title'],
            'description' => $data['description'],
            'solution' => $data['solution'],
            'project_id' => $project?->getKey(),
            'user_id' => $user->getKey(),
            'image_path' => $image?->store('problems', 'public'),
        ]);

        $this->compressCoverImage($problem, $image);
        $this->storeMedia($problem, $media, $user);

        if ($project) {
            $project->recordActivity(
                'problem_linked',
                'Problem "'.$problem->title.'" was submitted under the project',
                ['problem_id' => $problem->getKey()]
            );
        }

        return $problem;
    }

    /**
     * Update a problem, replacing its cover image when a new one was uploaded.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, array<int, UploadedFile>>  $media
     */
    public function update(
        Problem $problem,
        array $data,
        ?Project $project,
        ?UploadedFile $image,
        array $media,
        User $user
    ): Problem {
        $previousProjectId = $problem->project_id;

        $attributes = [
            'title' => $data['title'],
            'description' => $data['description'],
            'solution' => $data['solution'],
            'project_id' => $project?->getKey(),
        ];

        if ($image) {
            if ($problem->image_path) {
                Storage::disk('public')->delete($problem->image_path);
            }

            $attributes['image_path'] = $image->store('problems', 'public');
        }

        $problem->update($attributes);

        $this->compressCoverImage($problem, $image);
        $this->storeMedia($problem, $media, $user);

        if ($project && $previousProjectId !== $project->getKey()) {
            $project->recordActivity(
                'problem_linked',
                'Problem "'.$problem->title.'" was linked to the project',
                ['problem_id' => $problem->getKey()]
            );
        }

        return $problem;
    }

    /**
     * Delete a problem together with its cover image and media files.
     */
    public function delete(Problem $problem): void
    {
        if ($problem->image_path) {
            Storage::disk('public')->delete($problem->image_path);
        }

        foreach ($problem->attachments()->get() as $attachment) {
            ProblemAttachmentStore::delete($attachment);
        }

        $problem->delete();
    }

    /**
     * Compress the stored cover image, if it produced a smaller file.
     *
     * The problem row is already saved at this point, so a skipped or failed
     * encode keeps the original file instead of losing the record.
     */
    private function compressCoverImage(Problem $problem, ?UploadedFile $image): void
    {
        if (! $image || ! $problem->image_path) {
            return;
        }

        $optimized = MediaCompressor::compress(
            'public',
            $problem->image_path,
            $image->getMimeType() ?: $image->getClientMimeType()
        );

        if ($optimized) {
            $problem->forceFill(['image_path' => $optimized['path']])->save();
        }
    }

    /**
     * Collect the uploaded media for every section from the request.
     *
     * @return array<string, array<int, UploadedFile>>
     */
    public function mediaFrom(Request $request): array
    {
        $media = [];

        foreach (array_keys(ProblemAttachment::SECTIONS) as $section) {
            $media[$section] = array_values(array_filter(
                (array) $request->file($section.'_media', []),
                fn ($file) => $file instanceof UploadedFile
            ));
        }

        return $media;
    }

    /**
     * Store the uploaded media for each section.
     *
     * @param  array<string, array<int, UploadedFile>>  $media
     */
    private function storeMedia(Problem $problem, array $media, User $user): void
    {
        foreach (array_keys(ProblemAttachment::SECTIONS) as $section) {
            foreach ($media[$section] ?? [] as $file) {
                ProblemAttachmentStore::store($problem, $file, $section, $user);
            }
        }
    }
}
