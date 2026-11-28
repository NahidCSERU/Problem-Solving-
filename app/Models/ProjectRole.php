<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectRole extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'name',
    ];

    /**
     * The project this responsibility belongs to.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The member assignments holding this responsibility.
     */
    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    /**
     * The employees holding this responsibility.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')->withTimestamps();
    }

    /**
     * Find the role with this name in the project (case insensitive) or create
     * it as a custom project role. Returns null for a blank name.
     */
    public static function resolveFor(Project $project, string $name): ?self
    {
        $name = trim($name);

        if ($name === '') {
            return null;
        }

        $existing = $project->roles()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->first();

        return $existing ?? $project->roles()->create(['name' => $name]);
    }
}
