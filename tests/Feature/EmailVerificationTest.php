<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_registering_queues_one_verification_email(): void
    {
        Queue::fake();

        $this->post('/register', [
            'name' => 'Ada',
            'email' => 'ada@example.com',
            'password' => 'correct-horse',
            'password_confirmation' => 'correct-horse',
        ])->assertRedirect('/dashboard');

        Queue::assertPushedTimes(SendQueuedNotifications::class, 1);
        Queue::assertPushedOn('alerts', SendQueuedNotifications::class, fn ($job) => $job->notification instanceof VerifyEmail);
        $this->assertFalse(User::sole()->hasVerifiedEmail());
    }

    #[DataProvider('protectedPages')]
    public function test_unverified_users_cannot_use_the_app(string $method, string $path): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->call($method, $path)
            ->assertRedirect('/email/verify');
    }

    /**
     * @return array<int, array<int, string>>
     */
    public static function protectedPages(): array
    {
        return [
            ['GET', '/dashboard'],
            ['GET', '/monitors'],
            ['POST', '/monitors'],
            ['POST', '/alert-channels'],
            ['POST', '/status-pages'],
        ];
    }

    public function test_the_notice_shows_the_address_and_can_send_a_new_link(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/email/verify')->assertOk()->assertSee($user->email);
        $this->followingRedirects()->from('/email/verify')->post('/email/verification-notification')
            ->assertSee('We sent a new link.');

        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    }

    public function test_the_link_in_the_email_verifies_the_account(): void
    {
        $user = User::factory()->unverified()->create();
        $link = (new VerifyEmail)->toMail($user)->actionUrl;

        // Opened in another browser: log in first, then continue to the link.
        $this->get($link)->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect($link);
        $this->get($link)->assertRedirect('/dashboard?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_expired_changed_and_foreign_links_do_not_work(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $link = fn (User $for, int $minutes) => URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes($minutes),
            ['id' => $for->id, 'hash' => sha1($for->email)],
        );

        $this->actingAs($user);
        $this->get($link($user, -1))->assertForbidden();
        $this->get($link($user, 60).'0')->assertForbidden();
        $this->get($link($other, 60))->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
    }

    public function test_changing_the_password_ends_other_sessions(): void
    {
        $user = User::factory()->create();
        $user->teams()->create(['name' => 'Team']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/alert-channels')->assertOk();

        // The owner of the address resets the password in another browser.
        $user->fresh()->forceFill(['password' => Hash::make('a-new-password')])->save();
        $this->app['auth']->forgetGuards();

        $this->get('/alert-channels')->assertRedirect('/login');
        $this->assertGuest();
    }
}
