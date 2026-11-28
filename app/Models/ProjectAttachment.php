<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class ProjectAttachment extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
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
     * The project the file belongs to.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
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
     * Determine whether the file is a PDF document.
     */
    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    /**
     * The Bootstrap icon matching the file type.
     */
    public function icon(): string
    {
        return match (true) {
            $this->isPdf() => 'bi-file-earmark-pdf',
            $this->isVideo() => 'bi-file-earmark-play',
            $this->isImage() => 'bi-file-earmark-image',
            default => 'bi-file-earmark',
        };
    }

    /**
     * The public URL of the stored file.
     */
    public function url(): string
    {
        return asset('storage/'.$this->path);
    }

    /**
     * The URL that streams the file with range support.
     */
    public function streamUrl(): string
    {
        return route('projects.attachments.stream', [$this->project_id, $this->getKey()]);
    }

    /**
     * A temporary signed URL for API clients (and any client that cannot send an auth header).
     */
    public function signedStreamUrl(): string
    {
        return URL::temporarySignedRoute('api.projects.attachments.stream', now()->addHour(), [
            'project' => $this->project_id,
            'attachment' => $this->getKey(),
        ]);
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
}
