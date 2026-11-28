<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Throwable;

class MediaCompressor
{
    /**
     * Whether the ffmpeg binary has been checked (and its result) for this request.
     */
    private static ?bool $available = null;

    /**
     * Compress a stored image or video in place.
     *
     * Returns the stored attributes after optimization, or null when the file
     * was left untouched (unsupported type, ffmpeg missing, or no size win).
     *
     * @return array{path: string, size: int, mime_type: string}|null
     */
    public static function compress(string $diskName, string $path, ?string $mimeType = null): ?array
    {
        if (! config('media.enabled', true) || ! self::available()) {
            return null;
        }

        $disk = Storage::disk($diskName);

        if (! $disk->exists($path)) {
            return null;
        }

        $absolutePath = $disk->path($path);
        $mimeType = $mimeType ?: ($disk->mimeType($path) ?: '');

        clearstatcache(true, $absolutePath);
        $originalSize = (int) filesize($absolutePath);
        $minimumSize = (int) config('media.min_size', 5 * 1024 * 1024);

        if ($originalSize <= 0 || $originalSize <= $minimumSize) {
            return null;
        }

        $plan = self::plan($absolutePath, $mimeType);
        $budget = self::budget();

        if ($plan === null || $budget === null) {
            return null;
        }

        $outputPath = self::temporaryPath($plan['extension']);

        try {
            if (! self::run($plan['command'], $outputPath, $budget)) {
                return null;
            }

            clearstatcache(true, $outputPath);
            $compressedSize = (int) filesize($outputPath);

            if ($compressedSize <= 0 || $compressedSize >= $originalSize) {
                return null;
            }

            $newPath = $plan['extension'] === strtolower(pathinfo($path, PATHINFO_EXTENSION))
                ? $path
                : preg_replace('/\.[^.]+$/', '', $path).'.'.$plan['extension'];

            if (! self::replace($disk->path($newPath), $outputPath)) {
                return null;
            }

            if ($newPath !== $path) {
                $disk->delete($path);
            }

            return [
                'path' => $newPath,
                'size' => $compressedSize,
                'mime_type' => $plan['mime_type'],
            ];
        } catch (Throwable $exception) {
            Log::warning('Media compression failed.', [
                'path' => $path,
                'message' => $exception->getMessage(),
            ]);

            return null;
        } finally {
            if (is_file($outputPath)) {
                @unlink($outputPath);
            }
        }
    }

    /**
     * Replace the trailing extension of a client file name with the one actually stored.
     */
    public static function withExtension(string $name, string $path): string
    {
        $extension = pathinfo($path, PATHINFO_EXTENSION);

        if ($extension === '' || ! str_contains($name, '.')) {
            return $name;
        }

        return preg_replace('/\.[^.]+$/', '.'.$extension, $name);
    }

    /**
     * Check that ffmpeg can actually be executed before shelling out to it.
     */
    public static function available(): bool
    {
        if (self::$available !== null) {
            return self::$available;
        }

        try {
            $process = new Process([(string) config('media.ffmpeg', 'ffmpeg'), '-version']);
            $process->setTimeout(10);
            $process->run();

            return self::$available = $process->isSuccessful();
        } catch (Throwable) {
            return self::$available = false;
        }
    }

    /**
     * Forget the cached availability check (used by tests).
     */
    public static function flushAvailability(): void
    {
        self::$available = null;
    }

    /**
     * Build the ffmpeg command and the resulting file type for a stored file.
     *
     * @return array{command: array<int, string>, extension: string, mime_type: string}|null
     */
    private static function plan(string $absolutePath, string $mimeType): ?array
    {
        $ffmpeg = (string) config('media.ffmpeg', 'ffmpeg');
        $base = [$ffmpeg, '-nostdin', '-hide_banner', '-loglevel', 'error', '-y', '-i', $absolutePath];

        return match (true) {
            $mimeType === 'image/png' => [
                'command' => [
                    ...$base,
                    '-map_metadata', '-1',
                    '-c:v', 'png',
                    '-compression_level', (string) config('media.image.png_compression_level', 9),
                    '-pred', 'mixed',
                ],
                'extension' => 'png',
                'mime_type' => 'image/png',
            ],

            in_array($mimeType, ['image/jpeg', 'image/jpg'], true) => [
                'command' => [
                    ...$base,
                    '-map_metadata', '-1',
                    '-c:v', 'mjpeg',
                    '-q:v', (string) config('media.image.jpeg_quality', 2),
                    '-huffman', 'optimal',
                ],
                'extension' => 'jpg',
                'mime_type' => 'image/jpeg',
            ],

            $mimeType === 'image/webp' => [
                'command' => [
                    ...$base,
                    '-map_metadata', '-1',
                    '-c:v', 'libwebp',
                    '-lossless', '1',
                    '-compression_level', (string) config('media.image.webp_compression_level', 6),
                ],
                'extension' => 'webp',
                'mime_type' => 'image/webp',
            ],

            $mimeType === 'video/webm' => [
                'command' => [
                    ...$base,
                    '-map_metadata', '-1',
                    '-c:v', 'libvpx-vp9',
                    '-crf', (string) config('media.video.crf', 20),
                    '-b:v', '0',
                    '-row-mt', '1',
                    '-deadline', 'good',
                    '-cpu-used', '2',
                    '-c:a', 'libopus',
                    '-b:a', '96k',
                ],
                'extension' => 'webm',
                'mime_type' => 'video/webm',
            ],

            str_starts_with($mimeType, 'video/') => [
                'command' => [
                    ...$base,
                    '-map_metadata', '-1',
                    '-c:v', 'libx264',
                    '-preset', (string) config('media.video.preset', 'veryfast'),
                    '-crf', (string) config('media.video.crf', 20),
                    '-pix_fmt', 'yuv420p',
                    '-c:a', 'aac',
                    '-b:a', (string) config('media.video.audio_bitrate', '128k'),
                    '-movflags', '+faststart',
                ],
                'extension' => 'mp4',
                'mime_type' => 'video/mp4',
            ],

            default => null,
        };
    }

    /**
     * Run ffmpeg, writing to the given output path, within the given time budget.
     *
     * @param  array<int, string>  $command
     */
    private static function run(array $command, string $outputPath, float $budget): bool
    {
        $process = new Process([...$command, $outputPath]);
        $process->setTimeout($budget);
        $process->run();

        return $process->isSuccessful();
    }

    /**
     * How long ffmpeg may run before PHP's own execution limit would kill the request.
     *
     * Returns null when there is not enough time left to finish an encode, so the
     * upload is stored as-is instead of timing out mid-encode.
     */
    private static function budget(): ?float
    {
        $limit = (int) ini_get('max_execution_time');
        $configured = (float) config('media.timeout', 300);

        if ($limit <= 0) {
            return $configured;
        }

        $startedAt = (float) ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true));
        $remaining = $limit - (microtime(true) - $startedAt);

        if ($remaining < (float) config('media.min_remaining', 5)) {
            return null;
        }

        // Leave a moment for the database write and the redirect after ffmpeg exits.
        return min($configured, max(1.0, $remaining - 1.0));
    }

    /**
     * A unique path for ffmpeg to create. Unlike tempnam() this does not create
     * an extensionless placeholder file that would be orphaned after renaming.
     */
    private static function temporaryPath(string $extension): string
    {
        return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR
            .'psms-media-'.bin2hex(random_bytes(8)).'.'.$extension;
    }

    /**
     * Move a temporary file over the destination path.
     */
    private static function replace(string $destination, string $temporaryPath): bool
    {
        if (! is_dir(dirname($destination))) {
            return false;
        }

        if (@rename($temporaryPath, $destination)) {
            return true;
        }

        return @copy($temporaryPath, $destination);
    }
}
