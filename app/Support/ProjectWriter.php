<?php

namespace App\Support;

use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\ProjectRole;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ProjectWriter
{
    /**
     * Create a project with its standard roles, first members and attachments.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $members
     * @param  array<int, UploadedFile>  $attachments
     */
    public function create(array $data, array $members, array $attachments, User $user): Project
    {
        return DB::transaction(function () use ($data, $members, $attachments, $user) {
            $project = Project::create([
                'name' => $data['name'],
                'project_category_id' => $data['project_category_id'],
                'description' => $data['description'],
                'status' => $data['status'],
                'start_date' => $data['start_date'] ?? null,
                'expected_end_date' => $data['expected_end_date'] ?? null,
                'created_by' => $user->getKey(),
            ]);

            // Every project starts with the standard responsibilities; they
            // can be renamed or removed like any custom project role.
            foreach (Project::DEFAULT_ROLES as $roleName) {
                $project->roles()->firstOrCreate(['name' => $roleName]);
            }

            foreach ($members as $member) {
                $role = ProjectRole::resolveFor($project, (string) ($member['role_name'] ?? ''));

                if (! $role) {
                    continue;
                }

                $project->members()->firstOrCreate(
                    ['project_role_id' => $role->getKey(), 'user_id' => (int) $member['user_id']],
                    ['assigned_by' => $user->getKey()]
                );
            }

            foreach ($attachments as $file) {
                $this->storeAttachment($project, $file, $user);
            }

            $project->recordActivity('created', 'Project created', [
                'name' => $project->name,
                'status' => $project->statusLabel(),
            ]);

            return $project;
        });
    }

    /**
     * Update a project, recording every relevant change in its history.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $attachments
     */
    public function update(Project $project, array $data, array $attachments, User $user): Project
    {
        $previousStatus = $project->status;
        $previousCategoryId = $project->project_category_id;
        $previousCategoryName = $project->category?->name;

        $project->fill([
            'name' => $data['name'],
            'project_category_id' => $data['project_category_id'],
            'description' => $data['description'],
            'status' => $data['status'],
            'start_date' => $data['start_date'] ?? null,
            'expected_end_date' => $data['expected_end_date'] ?? null,
        ]);

        $changedFields = array_keys($project->getDirty());
        $project->save();

        $label = fn (string $field) => str_replace('_', ' ', $field);

        if ($previousStatus !== $project->status) {
            $project->recordActivity(
                'status_changed',
                'Status changed from '.(Project::STATUSES[$previousStatus] ?? $previousStatus).' to '.$project->statusLabel(),
                ['status' => ['from' => Project::STATUSES[$previousStatus] ?? $previousStatus, 'to' => $project->statusLabel()]]
            );
        }

        if ($previousCategoryId !== $project->project_category_id) {
            $newCategoryName = $project->category?->name;

            $project->recordActivity(
                'category_changed',
                'Category changed from '.($previousCategoryName ?? 'none').' to '.($newCategoryName ?? 'none'),
                ['category' => ['from' => $previousCategoryName, 'to' => $newCategoryName]]
            );
        }

        $detailFields = array_values(array_diff($changedFields, ['status', 'project_category_id']));

        if ($detailFields !== []) {
            $project->recordActivity(
                'updated',
                'Project details updated: '.implode(', ', array_map($label, $detailFields)),
                ['fields' => array_map($label, $detailFields)]
            );
        }

        foreach ($attachments as $file) {
            $this->storeAttachment($project, $file, $user);
        }

        return $project;
    }

    /**
     * Delete a project together with its stored files.
     */
    public function delete(Project $project): void
    {
        DB::transaction(function () use ($project) {
            foreach ($project->attachments()->get() as $attachment) {
                ProjectAttachmentStore::delete($attachment);
            }

            $project->delete();
        });
    }

    /**
     * Store an attachment for the project and record it in the history.
     */
    public function storeAttachment(Project $project, UploadedFile $file, User $user): ProjectAttachment
    {
        $attachment = ProjectAttachmentStore::store($project, $file, $user);

        $project->recordActivity(
            'attachment_uploaded',
            'Attachment "'.$attachment->original_name.'" uploaded',
            ['attachment' => $attachment->original_name]
        );

        return $attachment;
    }
}
