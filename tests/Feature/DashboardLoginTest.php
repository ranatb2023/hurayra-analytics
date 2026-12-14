<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signOut();
    }

    public function test_guests_are_sent_to_the_login_page_and_api_calls_get_401(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/settings/integrations')->assertRedirect('/login');
        $this->getJson('/api/metrics/summary?granularity=month')->assertUnauthorized();
        $this->get('/report/client')->assertRedirect('/login');

        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_a_user_signs_in_and_out(): void
    {
        User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'correct horse battery']);

        $this->from('/login')->post('/login', ['email' => 'admin@example.test', 'password' => 'wrong password'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'correct horse battery'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->get('/login')->assertRedirect(route('dashboard'));

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => 'nobody@example.test', 'password' => 'guess '.$attempt]);
        }

        $this->post('/login', ['email' => 'nobody@example.test', 'password' => 'guess 6'])->assertTooManyRequests();
    }

    public function test_the_command_creates_a_user_and_resets_a_password(): void
    {
        $this->artisan('dashboard:user', ['email' => 'Owner@Example.test'])
            ->expectsQuestion('Password (at least 12 characters)', 'a long enough password')
            ->expectsQuestion('Confirm password', 'a long enough password')
            ->expectsOutput('Created the dashboard login owner@example.test.')
            ->assertSuccessful();
        $this->assertTrue(auth()->validate(['email' => 'owner@example.test', 'password' => 'a long enough password']));

        $this->artisan('dashboard:user', ['email' => 'owner@example.test'])
            ->expectsQuestion('Password (at least 12 characters)', 'short')
            ->assertExitCode(2);

        $this->artisan('dashboard:user', ['email' => 'owner@example.test'])
            ->expectsQuestion('Password (at least 12 characters)', 'another long password')
            ->expectsQuestion('Confirm password', 'another long password')
            ->expectsOutput('Password updated for owner@example.test.')
            ->assertSuccessful();
        $this->assertDatabaseCount('users', 1);
        $this->assertTrue(auth()->validate(['email' => 'owner@example.test', 'password' => 'another long password']));
    }
}
