<?php

namespace Tests\Feature;

use App\Models\Problem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProblemMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', config('psms.admin.email'))->firstOrFail();
    }

    public function test_description_and_solution_accept_images_and_videos(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->post(route('problems.store'), [
            'title' => 'Checkout returns a 500 error',
            'description' => '<p>Checkout fails when the cart contains a discount.</p>',
            'solution' => '<p>Rebuild the payment intent before charging.</p>',
            'image' => UploadedFile::fake()->image('cover.png', 800, 600),
            'description_media' => [
                UploadedFile::fake()->create('walkthrough.mp4', 4096, 'video/mp4'),
                UploadedFile::fake()->image('error.png', 800, 600),
            ],
            'solution_media' => [
                UploadedFile::fake()->image('fixed.png', 800, 600),
            ],
        ])->assertRedirect(route('problems.index'));

        $problem = Problem::with('attachments')->firstOrFail();

        $this->assertCount(3, $problem->attachments);
        $this->assertSame(2, $problem->attachments->where('section', 'description')->count());
        $this->assertSame(1, $problem->attachments->where('section', 'solution')->count());

        $video = $problem->attachments->firstWhere('mime_type', 'video/mp4');

        $this->assertNotNull($video);
        $this->assertTrue($video->isVideo());
        Storage::disk('public')->assertExists($video->path);

        $this->actingAs($this->admin())
            ->get(route('problems.show', $problem))
            ->assertOk()
            ->assertSee('Description media')
            ->assertSee('Solution media')
            ->assertSee('media-video', false)
            ->assertSee($video->streamUrl(), false);

        $this->actingAs($this->admin())
            ->get($video->streamUrl())
            ->assertOk()
            ->assertHeader('content-type', 'video/mp4');
    }

    public function test_media_is_rejected_when_it_is_not_an_image_or_video(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->post(route('problems.store'), [
            'title' => 'Unsupported media',
            'description' => '<p>Description.</p>',
            'solution' => '<p>Solution.</p>',
            'image' => UploadedFile::fake()->image('cover.png', 800, 600),
            'description_media' => [
                UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
            ],
        ])->assertSessionHasErrors('description_media.0');

        $this->assertDatabaseCount('problems', 0);
        $this->assertDatabaseCount('problem_attachments', 0);
    }

    public function test_media_can_be_deleted_and_is_cleaned_up_with_the_problem(): void
    {
        Storage::fake('public');

        $problem = Problem::factory()->create();
        $path = 'problems/'.$problem->id.'/clip.mp4';

        Storage::disk('public')->put($path, 'video');

        $attachment = $problem->attachments()->create([
            'section' => 'description',
            'path' => $path,
            'original_name' => 'clip.mp4',
            'mime_type' => 'video/mp4',
            'size' => 5,
            'uploaded_by' => $this->admin()->id,
        ]);

        $this->actingAs($this->admin())
            ->delete(route('problems.attachments.destroy', [$problem, $attachment]))
            ->assertRedirect();

        $this->assertModelMissing($attachment);
        Storage::disk('public')->assertMissing($path);

        $otherPath = 'problems/'.$problem->id.'/screenshot.png';
        Storage::disk('public')->put($otherPath, 'image');

        $keptAttachment = $problem->attachments()->create([
            'section' => 'solution',
            'path' => $otherPath,
            'original_name' => 'screenshot.png',
            'mime_type' => 'image/png',
            'size' => 5,
            'uploaded_by' => $this->admin()->id,
        ]);

        $this->actingAs($this->admin())
            ->delete(route('problems.destroy', $problem))
            ->assertRedirect(route('problems.index'));

        $this->assertDatabaseCount('problem_attachments', 0);
        Storage::disk('public')->assertMissing($keptAttachment->path);
    }

    public function test_edit_screen_lists_the_media_that_can_be_replaced(): void
    {
        Storage::fake('public');

        $problem = Problem::factory()->create();

        $problem->attachments()->create([
            'section' => 'description',
            'path' => 'problems/'.$problem->id.'/before.webp',
            'original_name' => 'before.webp',
            'mime_type' => 'image/webp',
            'size' => 2048,
            'uploaded_by' => $this->admin()->id,
        ]);

        $this->actingAs($this->admin())
            ->get(route('problems.edit', $problem))
            ->assertOk()
            ->assertSee('Description images &amp; videos', false)
            ->assertSee('Current description media')
            ->assertSee('before.webp');
    }
}
