<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Problem extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'project_id',
        'title',
        'description',
        'image_path',
        'solution',
    ];

    /**
     * The employee that submitted the problem.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The project the problem was submitted under, when there is one.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Limit the query to problems whose title or ID match the term.
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(function (Builder $query) use ($term, $like) {
            $query->where('title', 'like', $like);

            if (ctype_digit($term)) {
                $query->orWhere('id', (int) $term);
            }
        });
    }

    /**
     * The images and videos attached to the description and solution.
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(ProblemAttachment::class)->oldest('id');
    }

    /**
     * The media attached to one of the problem sections.
     */
    public function attachmentsFor(string $section): HasMany
    {
        return $this->attachments()->where('section', $section);
    }

    /**
     * The employees that added this problem to their learned list.
     */
    public function learners(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'learned_problems')
            ->withPivot('learned_at')
            ->withTimestamps();
    }
}
