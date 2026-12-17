<?php

namespace Tests\Feature;

use App\Enums\TeamRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_can_open_the_authentication_pages(): void
    {
        foreach (['/login', '/register', '/forgot-password', '/reset-password/token'] as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_a_user_can_open_the_confirm_password_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/user/confirm-password')->assertOk();
    }

    public function test_registering_creates_a_user_who_owns_a_team(): void
    {
        $this->post('/register', [
            'name' => 'Ada',
            'email' => 'Ada@Example.com',
            'password' => 'correct-horse',
            'password_confirmation' => 'correct-horse',
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'ada@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame("Ada's team", $user->teams->sole()->name);
        $this->assertSame(TeamRole::Owner, $user->teams->sole()->pivot->role);
        $this->assertSame(['email' => 'ada@example.com'], $user->teams->sole()->alertChannels()->sole()->config);
        $this->get('/dashboard')->assertRedirect('/email/verify');
    }

    public function test_a_very_long_name_still_gets_a_team(): void
    {
        $this->post('/register', [
            'name' => str_repeat('a', 255),
            'email' => 'long@example.com',
            'password' => 'correct-horse',
            'password_confirmation' => 'correct-horse',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseCount('teams', 1);
    }

    public function test_invalid_registration_creates_nothing(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->post('/register', [
            'name' => 'Ada',
            'email' => 'ada@example.com',
            'password' => 'correct-horse',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseEmpty('teams');
    }

    public function test_a_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_repeated_failed_logins_are_throttled(): void
    {
        $user = User::factory()->create();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_a_user_can_reset_a_forgotten_password(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');

        $token = Notification::sent($user, ResetPassword::class)->sole()->token;
        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ])->assertSessionHasNoErrors()->assertRedirect('/login');

        $this->assertTrue(Hash::check('a-new-password', $user->fresh()->password));
    }
}
