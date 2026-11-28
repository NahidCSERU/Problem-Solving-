<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'employee_code',
        'designation',
        'department',
        'phone',
        'bio',
        'password',
        'is_active',
        'last_login_at',
    ];

    /**
     * Per-request cache of the resolved permission names.
     *
     * @var list<string>|null
     */
    private ?array $permissionCache = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The roles assigned to the employee.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    /**
     * Permissions granted to the employee directly, outside of a role.
     */
    public function directPermissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_user')->withTimestamps();
    }

    /**
     * The problems submitted by the employee.
     */
    public function problems(): HasMany
    {
        return $this->hasMany(Problem::class);
    }

    /**
     * The projects the employee is a member of.
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_members')
            ->withPivot('project_role_id')
            ->withTimestamps();
    }

    /**
     * The project responsibilities (one row per role) assigned to the employee.
     */
    public function projectAssignments(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    /**
     * The problems the employee has added to their learned list.
     */
    public function learnedProblems(): BelongsToMany
    {
        return $this->belongsToMany(Problem::class, 'learned_problems')
            ->withPivot('learned_at')
            ->withTimestamps();
    }

    /**
     * Every permission name granted through roles or direct assignment.
     *
     * @return list<string>
     */
    public function permissionNames(): array
    {
        return $this->permissionCache ??= collect()
            ->merge(
                $this->roles()
                    ->with('permissions')
                    ->get()
                    ->flatMap(fn (Role $role) => $role->permissions->pluck('name'))
            )
            ->merge($this->directPermissions()->pluck('name'))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Determine whether the employee holds the given permission.
     */
    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissionNames(), true);
    }

    /**
     * Determine whether the employee holds any of the given permissions.
     *
     * @param  string|array<int, string>  $permissions
     */
    public function hasAnyPermission(string|array $permissions): bool
    {
        foreach ((array) $permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the employee holds the given role.
     */
    public function hasRole(string $role): bool
    {
        return $this->roles()->where('name', $role)->exists();
    }

    /**
     * Determine whether the employee is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Determine whether the problem is already in the learned list.
     */
    public function hasLearned(Problem $problem): bool
    {
        return $this->learnedProblems()->where('problems.id', $problem->getKey())->exists();
    }

    /**
     * Learned problems, total problems and the resulting progress percentage.
     *
     * @return array{learned: int, total: int, percent: int}
     */
    public function learningStats(): array
    {
        $learned = $this->learnedProblems()->count();
        $total = Problem::query()->count();

        return [
            'learned' => $learned,
            'total' => $total,
            'percent' => $total > 0 ? (int) round($learned / $total * 100) : 0,
        ];
    }

    /**
     * Initials used by the avatar badges.
     */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $initials = '';

        foreach (array_slice(array_filter($words), 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $initials !== '' ? $initials : '?';
    }

    /**
     * Forget the memoized permission names, e.g. after roles change.
     */
    public function forgetPermissionCache(): void
    {
        $this->permissionCache = null;
    }
}
