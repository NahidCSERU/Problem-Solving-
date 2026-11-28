<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    /**
     * Permissions the application code relies on. They may be re-assigned
     * but never deleted, so access control cannot be broken by accident.
     *
     * @var list<string>
     */
    public const CORE = [
        'problems.view',
        'problems.create',
        'problems.edit',
        'problems.delete',
        'problems.learn',
        'users.view',
        'users.manage',
        'roles.manage',
        'projects.view',
        'projects.create',
        'projects.edit',
        'projects.delete',
        'projects.members',
        'projects.categories',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'label',
        'group',
    ];

    /**
     * The roles that hold this permission.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    /**
     * The users granted this permission directly.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * Determine whether the permission is required by application code.
     */
    public function isCore(): bool
    {
        return in_array($this->name, self::CORE, true);
    }
}
