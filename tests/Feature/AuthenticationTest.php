<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_guests_are_redirected_to_the_login_screen(): void
    {
        $this->get('/problems')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/users')->assertRedirect(route('login'));
    }

    public function test_login_screen_is_available(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Office email');
    }

    public function test_seeded_administrator_can_log_in(): void
    {
        $response = $this->post(route('login.store'), [
            'email' => config('psms.admin.email'),
            'password' => config('psms.admin.password'),
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $admin = User::where('email', config('psms.admin.email'))->firstOrFail();
        $this->assertNotNull($admin->last_login_at);
        $this->assertTrue($admin->isAdmin());
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->post(route('login.store'), [
            'email' => config('psms.admin.email'),
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivated_accounts_cannot_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@psms.local',
            'password' => 'password',
            'is_active' => false,
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_employees_can_log_out(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_home_redirects_authenticated_employees_to_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->get('/')->assertRedirect(route('login'));
        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
    }
}
