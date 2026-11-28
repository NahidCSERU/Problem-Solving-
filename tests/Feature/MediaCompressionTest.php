<?php

namespace Tests\Feature;

use App\Models\Problem;
use App\Models\ProblemAttachment;
use App\Models\User;
use App\Support\MediaCompressor;
use App\Support\ProblemAttachmentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaCompressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        Storage::fake('public');

        // Most tests exercise the encoder itself; the threshold has its own tests.
        config(['media.min_size' => 0]);

        MediaCompressor::flushAvailability();
    }

    protected function tearDown(): void
    {
        MediaCompressor::flushAvailability();

        parent::tearDown();
    }

    public function test_uploads_are_stored_untouched_when_ffmpeg_is_missing(): void
    {
        config(['media.ffmpeg' => '/nonexistent/ffmpeg-binary']);
        MediaCompressor::flushAvailability();

        $attachment = ProblemAttachmentStore::store(
            Problem::factory()->create(),
            UploadedFile::fake()->image('photo.png', 60, 60),
            ProblemAttachment::SECTION_DESCRIPTION
        );

        Storage::disk('public')->assertExists($attachment->path);
        $this->assertSame(Storage::disk('public')->size($attachment->path), $attachment->size);
        $this->assertSame('image/png', $attachment->mime_type);
    }

    public function test_compression_can_be_disabled(): void
    {
        config([
            'media.enabled' => false,
            'media.ffmpeg' => $this->fakeFfmpeg(),
        ]);
        MediaCompressor::flushAvailability();

        $attachment = ProblemAttachmentStore::store(
            Problem::factory()->create(),
            UploadedFile::fake()->image('photo.png', 60, 60),
            ProblemAttachment::SECTION_SOLUTION
        );

        $this->assertGreaterThan(4, $attachment->size);
    }

    public function test_a_smaller_ffmpeg_output_replaces_the_stored_image(): void
    {
        config(['media.ffmpeg' => $this->fakeFfmpeg()]);
        MediaCompressor::flushAvailability();

        $attachment = ProblemAttachmentStore::store(
            Problem::factory()->create(),
            UploadedFile::fake()->image('photo.png', 60, 60),
            ProblemAttachment::SECTION_SOLUTION
        );

        $this->assertSame(4, $attachment->size);
        $this->assertSame(4, Storage::disk('public')->size($attachment->path));
        $this->assertSame('image/png', $attachment->mime_type);
    }

    public function test_a_failing_encoder_keeps_the_original_upload(): void
    {
        config(['media.ffmpeg' => $this->fakeFfmpeg('exit 1')]);
        MediaCompressor::flushAvailability();

        $file = UploadedFile::fake()->image('photo.png', 60, 60);
        $originalSize = $file->getSize();

        $attachment = ProblemAttachmentStore::store(
            Problem::factory()->create(),
            $file,
            ProblemAttachment::SECTION_DESCRIPTION
        );

        $this->assertSame($originalSize, $attachment->size);
        $this->assertSame($originalSize, Storage::disk('public')->size($attachment->path));
    }

    public function test_a_larger_output_is_discarded(): void
    {
        config(['media.ffmpeg' => $this->fakeFfmpeg("for last in \"\$@\"; do :; done\nhead -c 100000 /dev/zero > \"\$last\"")]);
        MediaCompressor::flushAvailability();

        $file = UploadedFile::fake()->image('photo.png', 20, 20);
        $originalSize = $file->getSize();

        $attachment = ProblemAttachmentStore::store(
            Problem::factory()->create(),
            $file,
            ProblemAttachment::SECTION_DESCRIPTION
        );

        $this->assertSame($originalSize, $attachment->size);
    }

    public function test_videos_are_transcoded_and_the_extension_follows_the_output(): void
    {
        Storage::disk('public')->put('videos/clip.mov', str_repeat('a', 500));
        config(['media.ffmpeg' => $this->fakeFfmpeg()]);
        MediaCompressor::flushAvailability();

        $result = MediaCompressor::compress('public', 'videos/clip.mov', 'video/quicktime');

        $this->assertNotNull($result);
        $this->assertSame('videos/clip.mp4', $result['path']);
        $this->assertSame('video/mp4', $result['mime_type']);
        $this->assertSame(4, $result['size']);

        Storage::disk('public')->assertMissing('videos/clip.mov');
        Storage::disk('public')->assertExists('videos/clip.mp4');
    }

    public function test_no_temporary_files_are_left_in_the_system_temp_directory(): void
    {
        $before = glob(sys_get_temp_dir().'/psms-media-*') ?: [];

        config(['media.ffmpeg' => $this->fakeFfmpeg()]);
        MediaCompressor::flushAvailability();

        ProblemAttachmentStore::store(
            Problem::factory()->create(),
            UploadedFile::fake()->image('photo.png', 60, 60),
            ProblemAttachment::SECTION_DESCRIPTION
        );

        $after = glob(sys_get_temp_dir().'/psms-media-*') ?: [];

        $this->assertSame([], array_values(array_diff($after, $before)));
    }

    public function test_encoding_is_skipped_when_php_has_too_little_time_left(): void
    {
        $previousIni = ini_get('max_execution_time');
        $previousRequestTime = $_SERVER['REQUEST_TIME_FLOAT'] ?? null;

        ini_set('max_execution_time', '30');
        $_SERVER['REQUEST_TIME_FLOAT'] = microtime(true) - 29.0;

        try {
            config(['media.ffmpeg' => $this->fakeFfmpeg()]);
            MediaCompressor::flushAvailability();

            $file = UploadedFile::fake()->image('photo.png', 60, 60);
            $originalSize = $file->getSize();

            $attachment = ProblemAttachmentStore::store(
                Problem::factory()->create(),
                $file,
                ProblemAttachment::SECTION_DESCRIPTION
            );

            $this->assertSame($originalSize, $attachment->size);
            Storage::disk('public')->assertExists($attachment->path);
            $this->assertSame($originalSize, Storage::disk('public')->size($attachment->path));
        } finally {
            ini_set('max_execution_time', $previousIni === false ? '0' : $previousIni);

            if ($previousRequestTime === null) {
                unset($_SERVER['REQUEST_TIME_FLOAT']);
            } else {
                $_SERVER['REQUEST_TIME_FLOAT'] = $previousRequestTime;
            }
        }
    }

    public function test_a_hung_encoder_is_killed_and_the_upload_row_remains(): void
    {
        config([
            'media.ffmpeg' => $this->fakeFfmpeg('sleep 5'),
            'media.timeout' => 1,
        ]);
        MediaCompressor::flushAvailability();

        $file = UploadedFile::fake()->image('photo.png', 60, 60);
        $originalSize = $file->getSize();

        $startedAt = microtime(true);
        $attachment = ProblemAttachmentStore::store(
            Problem::factory()->create(),
            $file,
            ProblemAttachment::SECTION_DESCRIPTION
        );

        $this->assertLessThan(4, microtime(true) - $startedAt);
        $this->assertDatabaseHas('problem_attachments', ['id' => $attachment->id]);
        $this->assertSame($originalSize, Storage::disk('public')->size($attachment->path));
    }

    public function test_files_at_or_below_five_megabytes_are_not_encoded(): void
    {
        config([
            'media.ffmpeg' => $this->fakeFfmpeg(),
            'media.min_size' => 5 * 1024 * 1024,
        ]);
        MediaCompressor::flushAvailability();

        $file = UploadedFile::fake()->image('photo.png', 60, 60);
        $originalSize = $file->getSize();

        $attachment = ProblemAttachmentStore::store(
            Problem::factory()->create(),
            $file,
            ProblemAttachment::SECTION_DESCRIPTION
        );

        $this->assertSame($originalSize, $attachment->size);
        $this->assertSame($originalSize, Storage::disk('public')->size($attachment->path));
    }

    public function test_files_above_five_megabytes_are_encoded(): void
    {
        Storage::disk('public')->put('big/photo.png', random_bytes(6 * 1024 * 1024));

        config([
            'media.ffmpeg' => $this->fakeFfmpeg(),
            'media.min_size' => 5 * 1024 * 1024,
        ]);
        MediaCompressor::flushAvailability();

        $result = MediaCompressor::compress('public', 'big/photo.png', 'image/png');

        $this->assertNotNull($result);
        $this->assertSame(4, $result['size']);
    }

    public function test_xhr_problem_submissions_get_a_json_redirect(): void
    {
        config(['media.enabled' => false]);

        $admin = User::where('email', config('psms.admin.email'))->firstOrFail();

        $response = $this->actingAs($admin)->post('/problems', [
            'title' => 'XHR problem',
            'description' => 'A description',
            'solution' => 'A solution',
            'image' => UploadedFile::fake()->image('cover.png', 320, 240),
        ], ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']);

        $response->assertOk()->assertJsonStructure(['redirect']);
        $this->assertStringContainsString('/problems', $response->json('redirect'));
        $this->assertDatabaseHas('problems', ['title' => 'XHR problem']);
    }

    public function test_xhr_validation_errors_are_returned_as_json(): void
    {
        $admin = User::where('email', config('psms.admin.email'))->firstOrFail();

        $this->actingAs($admin)
            ->post('/problems', [], ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'description', 'solution', 'image']);
    }

    public function test_unsupported_mime_types_are_left_alone(): void
    {
        Storage::disk('public')->put('documents/report.pdf', '%PDF-1.4 fake');
        config(['media.ffmpeg' => $this->fakeFfmpeg()]);
        MediaCompressor::flushAvailability();

        $this->assertNull(MediaCompressor::compress('public', 'documents/report.pdf', 'application/pdf'));
        Storage::disk('public')->assertExists('documents/report.pdf');
    }

    /**
     * Create an executable stand-in for ffmpeg that accepts "-version" and
     * otherwise runs the supplied body, with the output path as "$last".
     */
    private function fakeFfmpeg(string $body = "for last in \"\$@\"; do :; done\nprintf 'tiny' > \"\$last\""): string
    {
        $path = sys_get_temp_dir().'/psms-fake-ffmpeg-'.bin2hex(random_bytes(6)).'.sh';

        file_put_contents($path, "#!/bin/sh\nif [ \"\$1\" = \"-version\" ]; then\n    echo 'ffmpeg version fake'\n    exit 0\nfi\n".$body."\n");
        chmod($path, 0755);

        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return $path;
    }
}
