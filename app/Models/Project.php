<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Project extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_ON_HOLD = 'on_hold';

    /**
     * Selectable project statuses: value => label.
     *
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_ON_HOLD => 'On Hold',
    ];

    /**
     * The responsibilities every new project starts with. They are ordinary
     * project roles: they can be renamed or removed like a custom role.
     *
     * @var list<string>
     */
    public const DEFAULT_ROLES = [
        'UI/UX Designer',
        'Frontend Developer',
        'Backend Developer',
        'Mobile App Developer',
        'Project Manager',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'project_category_id',
        'description',
        'status',
        'start_date',
        'expected_end_date',
        'created_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'expected_end_date' => 'date',
        ];
    }

    /**
     * The category the project is filed under.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class, 'project_category_id');
    }

    /**
     * The employee that created the project.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The project-specific roles that exist inside this project.
     */
    public function roles(): HasMany
    {
        return $this->hasMany(ProjectRole::class)->orderBy('name');
    }

    /**
     * The member assignments (one row per responsibility).
     */
    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    /**
     * The employees assigned to the project, with their project role.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')
            ->withPivot('project_role_id')
            ->withTimestamps();
    }

    /**
     * The uploaded images and PDFs.
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(ProjectAttachment::class)->latest();
    }

    /**
     * The project activity history, newest first.
     */
    public function activities(): HasMany
    {
        return $this->hasMany(ProjectActivity::class)->latest();
    }

    /**
     * The problems submitted under the project.
     */
    public function problems(): HasMany
    {
        return $this->hasMany(Problem::class);
    }

    /**
     * Limit the query to the projects the employee may see.
     *
     * Employees with the global "view projects" permission see every project;
     * everybody else only sees the projects they are a member of.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasPermission('projects.view')) {
            return $query;
        }

        return $query->whereHas('members', fn (Builder $members) => $members->where('user_id', $user->getKey()));
    }

    /**
     * The projects the employee may see.
     */
    public static function accessibleFor(User $user): Builder
    {
        return static::query()->visibleTo($user);
    }

    /**
     * Limit the query to projects whose name or description match the term.
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(function (Builder $query) use ($term, $like) {
            $query->where('name', 'like', $like)
                ->orWhere('description', 'like', $like);

            if (ctype_digit($term)) {
                $query->orWhere('id', (int) $term);
            }
        });
    }

    /**
     * Determine whether the employee holds a responsibility in this project.
     */
    public function isMember(User $user): bool
    {
        return $this->members()->where('user_id', $user->getKey())->exists();
    }

    /**
     * Determine whether the employee may open the project.
     */
    public function canBeViewedBy(User $user): bool
    {
        return $user->hasPermission('projects.view') || $this->isMember($user);
    }

    /**
     * Determine whether the employee may assign members and manage the
     * project's own roles. Members with the permission may manage their own
     * project; a project manager may manage every project.
     */
    public function canManageMembers(User $user): bool
    {
        if (! $user->hasPermission('projects.members')) {
            return false;
        }

        return $user->hasPermission('projects.edit') || $this->isMember($user);
    }

    /**
     * The human readable status label.
     */
    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    /**
     * Bootstrap badge classes matching the status.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'text-bg-secondary-subtle text-secondary-emphasis border-secondary-subtle',
            self::STATUS_IN_PROGRESS => 'text-bg-primary-subtle text-primary-emphasis border-primary-subtle',
            self::STATUS_COMPLETED => 'text-bg-success-subtle text-success border-success-subtle',
            self::STATUS_ON_HOLD => 'text-bg-warning-subtle text-warning-emphasis border-warning-subtle',
            default => 'text-bg-light border',
        };
    }

    /**
     * The planned duration in days, inclusive of both dates.
     */
    public function durationInDays(): ?int
    {
        if (! $this->start_date || ! $this->expected_end_date) {
            return null;
        }

        return (int) $this->start_date->diffInDays($this->expected_end_date) + 1;
    }

    /**
     * A short duration label such as "45 days" or "3 months".
     */
    public function durationLabel(): ?string
    {
        $days = $this->durationInDays();

        if ($days === null) {
            return null;
        }

        if ($days <= 1) {
            return '1 day';
        }

        if ($days % 30 === 0) {
            return ($days / 30).' months';
        }

        if ($days % 7 === 0) {
            return ($days / 7).' '.Str::plural('week', $days / 7);
        }

        return $days.' '.Str::plural('day', $days);
    }

    /**
     * Append an entry to the project audit history.
     *
     * @param  array<string, mixed>  $changes
     */
    public function recordActivity(string $type, string $description, array $changes = []): ProjectActivity
    {
        return $this->activities()->create([
            'user_id' => auth()->id(),
            'type' => $type,
            'description' => $description,
            'changes' => $changes !== [] ? $changes : null,
        ]);
    }
}
