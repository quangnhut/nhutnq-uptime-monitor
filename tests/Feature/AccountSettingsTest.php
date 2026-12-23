<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/account')->assertRedirect('/login');
        $this->put('/user/profile-information', ['name' => 'Eve', 'email' => 'eve@example.com'])->assertRedirect('/login');
        $this->put('/user/password', [])->assertRedirect('/login');
    }

    public function test_the_page_shows_the_current_name_and_email(): void
    {
        $user = User::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.com']);

        $this->actingAs($user)->get('/account')
            ->assertOk()
            ->assertSee('value="Ada Lovelace"', false)
            ->assertSee('value="ada@example.com"', false);
    }

    public function test_changing_the_name_needs_no_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ada@example.com']);

        $this->followingRedirects()->actingAs($user)->from('/account')
            ->put('/user/profile-information', ['name' => 'Ada King', 'email' => 'ada@example.com'])
            ->assertSee('Account saved.');

        $this->assertSame('Ada King', $user->fresh()->name);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Notification::assertNothingSent();
    }

    public function test_changing_the_email_needs_the_current_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ada@example.com']);

        foreach ([null, 'wrong-password'] as $password) {
            $this->actingAs($user)->from('/account')
                ->put('/user/profile-information', ['name' => $user->name, 'email' => 'eve@example.com', 'current_password' => $password])
                ->assertRedirect('/account')
                ->assertSessionHasErrorsIn('updateProfileInformation', 'current_password');
        }

        $this->assertSame('ada@example.com', $user->fresh()->email);
        Notification::assertNothingSent();
    }

    public function test_a_new_email_must_be_verified_again(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ada@example.com']);

        $this->actingAs($user)->from('/account')
            ->put('/user/profile-information', ['name' => $user->name, 'email' => 'Ada.King@Example.com', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('ada.king@example.com', $user->email);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);

        // Locked out of the app, but still able to fix a mistyped address.
        $this->get('/monitors')->assertRedirect('/email/verify');
        $this->get('/email/verify')->assertSee(route('account.edit'));
        $this->get('/account')->assertOk()->assertSee('Open it to use the app again.');
    }

    public function test_the_email_must_be_valid_and_not_taken(): void
    {
        User::factory()->create(['email' => 'eve@example.com']);
        $user = User::factory()->create(['email' => 'ada@example.com']);

        foreach (['not-an-email', 'eve@example.com'] as $email) {
            $this->actingAs($user)->from('/account')
                ->put('/user/profile-information', ['name' => $user->name, 'email' => $email, 'current_password' => 'password'])
                ->assertSessionHasErrorsIn('updateProfileInformation', 'email');
        }

        $this->assertSame('ada@example.com', $user->fresh()->email);
    }

    public function test_changing_the_password_keeps_this_session_and_ends_the_others(): void
    {
        $user = User::factory()->create();
        $user->teams()->create(['name' => 'Team']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $otherSession = $this->app['session']->all();

        $this->followingRedirects()->from('/account')->put('/user/password', [
            'current_password' => 'password',
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ])->assertSee('Password changed.');

        $this->assertTrue(Hash::check('a-new-password', $user->fresh()->password));
        $this->get('/monitors')->assertOk();

        // A session that still holds the old password hash is logged out.
        $this->app['auth']->forgetGuards();
        $this->withSession($otherSession)->get('/monitors')->assertRedirect('/login');
    }

    public function test_the_password_needs_the_current_one_and_a_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from('/account')->put('/user/password', [
            'current_password' => 'wrong-password',
            'password' => 'a-new-password',
            'password_confirmation' => 'something-else',
        ])->assertSessionHasErrorsIn('updatePassword', ['current_password', 'password']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_errors_show_under_the_form_that_sent_them(): void
    {
        $user = User::factory()->create();

        $this->followingRedirects()->actingAs($user)->from('/account')
            ->put('/user/password', ['current_password' => 'wrong-password'])
            ->assertSee('id="current_password-error"', false)
            ->assertDontSee('id="profile_current_password-error"', false);
    }
}
