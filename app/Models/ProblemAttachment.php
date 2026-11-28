<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class ProblemAttachment extends Model
{
    public const SECTION_DESCRIPTION = 'description';

    public const SECTION_SOLUTION = 'solution';

    /**
     * The problem sections that accept media, keyed by the stored value.
     *
     * @var array<string, string>
     */
    public const SECTIONS = [
        self::SECTION_DESCRIPTION => 'Problem description',
        self::SECTION_SOLUTION => 'Solution',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'problem_id',
        'section',
        'path',
        'original_name',
        'mime_type',
        'size',
        'uploaded_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * The problem the file belongs to.
     */
    public function problem(): BelongsTo
    {
        return $this->belongsTo(Problem::class);
    }

    /**
     * The employee that uploaded the file.
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Determine whether the file is an image that can be previewed inline.
     */
    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }

    /**
     * Determine whether the file is a video that can be played inline.
     */
    public function isVideo(): bool
    {
        return str_starts_with((string) $this->mime_type, 'video/');
    }

    /**
     * The Bootstrap icon matching the file type.
     */
    public function icon(): string
    {
        return match (true) {
            $this->isVideo() => 'bi-file-earmark-play',
            $this->isImage() => 'bi-file-earmark-image',
            default => 'bi-file-earmark',
        };
    }

    /**
     * A human readable file size.
     */
    public function humanSize(): string
    {
        $bytes = (int) $this->size;

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0).' KB';
        }

        return $bytes.' B';
    }

    /**
     * The URL that streams the file with range support.
     */
    public function streamUrl(): string
    {
        return route('problems.attachments.stream', [$this->problem_id, $this->getKey()]);
    }

    /**
     * A temporary signed URL for API clients (and any client that cannot send an auth header).
     */
    public function signedStreamUrl(): string
    {
        return URL::temporarySignedRoute('api.problems.attachments.stream', now()->addHour(), [
            'problem' => $this->problem_id,
            'attachment' => $this->getKey(),
        ]);
    }

    /**
     * The readable name of the section the file is attached to.
     */
    public function sectionLabel(): string
    {
        return self::SECTIONS[$this->section] ?? 'Attachment';
    }
}
