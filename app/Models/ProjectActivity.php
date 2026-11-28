<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectActivity extends Model
{
    /**
     * Known activity types with their display metadata.
     *
     * @var array<string, array{label: string, icon: string, class: string}>
     */
    public const TYPES = [
        'created' => ['label' => 'Project created', 'icon' => 'bi-plus-circle', 'class' => 'text-primary'],
        'updated' => ['label' => 'Project updated', 'icon' => 'bi-pencil-square', 'class' => 'text-primary'],
        'status_changed' => ['label' => 'Status changed', 'icon' => 'bi-arrow-repeat', 'class' => 'text-info'],
        'category_changed' => ['label' => 'Category changed', 'icon' => 'bi-tags', 'class' => 'text-info'],
        'member_added' => ['label' => 'Member assigned', 'icon' => 'bi-person-plus', 'class' => 'text-success'],
        'member_removed' => ['label' => 'Member removed', 'icon' => 'bi-person-dash', 'class' => 'text-danger'],
        'member_role_updated' => ['label' => 'Responsibility updated', 'icon' => 'bi-person-gear', 'class' => 'text-warning'],
        'role_created' => ['label' => 'Project role created', 'icon' => 'bi-diagram-3', 'class' => 'text-success'],
        'role_updated' => ['label' => 'Project role renamed', 'icon' => 'bi-pencil', 'class' => 'text-warning'],
        'role_deleted' => ['label' => 'Project role deleted', 'icon' => 'bi-trash3', 'class' => 'text-danger'],
        'attachment_uploaded' => ['label' => 'Attachment uploaded', 'icon' => 'bi-paperclip', 'class' => 'text-success'],
        'attachment_deleted' => ['label' => 'Attachment deleted', 'icon' => 'bi-trash3', 'class' => 'text-danger'],
        'problem_linked' => ['label' => 'Problem linked', 'icon' => 'bi-bug', 'class' => 'text-primary'],
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'user_id',
        'type',
        'description',
        'changes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
        ];
    }

    /**
     * The project the activity belongs to.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The employee that performed the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Display metadata for the activity type.
     *
     * @return array{label: string, icon: string, class: string}
     */
    public function meta(): array
    {
        return self::TYPES[$this->type] ?? [
            'label' => ucfirst(str_replace('_', ' ', (string) $this->type)),
            'icon' => 'bi-activity',
            'class' => 'text-secondary',
        ];
    }
}
