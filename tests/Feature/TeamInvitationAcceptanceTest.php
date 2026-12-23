<?php

namespace Tests\Feature;

use App\Enums\TeamRole;
use App\Models\Monitor;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Notifications\InviteToTeam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TeamInvitationAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private Team $team;

    private TeamInvitation $invitation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
        $this->team = Team::factory()->create();
        $this->invitation = TeamInvitation::factory()->for($this->team)->create(['email' => 'grace@example.com']);
    }

    public function test_accepting_creates_a_verified_member_of_the_team(): void
    {
        $monitor = Monitor::factory()->for($this->team)->create(['name' => 'Shop']);
        $link = $this->link();

        $this->get($link)->assertOk()->assertSee('grace@example.com')->assertSee('Create account');
        $this->assertModelExists($this->invitation);

        $this->post($link, $this->form())->assertRedirect('/monitors');

        $user = User::where('email', 'grace@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasVerifiedEmail(), 'The link proves the address.');
        $this->assertSame([$this->team->id], $user->teams()->pluck('teams.id')->all(), 'No team of their own.');
        $this->assertSame(TeamRole::Member, $user->teams()->sole()->pivot->role);
        $this->assertModelMissing($this->invitation);
        $this->get('/monitors')->assertSee('Shop');
        $this->get("/monitors/{$monitor->id}")->assertOk();
        Notification::assertNothingSent();
    }

    public function test_the_address_cannot_be_changed(): void
    {
        $this->post($this->link(), [...$this->form(), 'email' => 'mallory@example.com']);

        $this->assertDatabaseMissing('users', ['email' => 'mallory@example.com']);
        $this->assertDatabaseHas('users', ['email' => 'grace@example.com']);
    }

    public function test_invalid_input_keeps_the_invitation(): void
    {
        $link = $this->link();

        $this->from($link)->post($link, [...$this->form(), 'password_confirmation' => 'different'])
            ->assertRedirect($link)
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'grace@example.com']);
        $this->assertModelExists($this->invitation);
    }

    public function test_an_address_that_registered_in_the_meantime_cannot_accept(): void
    {
        User::factory()->create(['email' => 'grace@example.com']);

        $this->post($this->link(), $this->form())->assertSessionHasErrors('email');

        $this->assertSame(0, $this->team->users()->count());
    }

    public function test_unsigned_changed_and_expired_links_do_not_work(): void
    {
        $other = TeamInvitation::factory()->create();
        $link = $this->link();
        $foreignLink = str_replace("/team-invitations/{$this->invitation->id}/", "/team-invitations/{$other->id}/", $link);

        $this->post("/team-invitations/{$this->invitation->id}/acceptance", $this->form())->assertForbidden();
        $this->post($foreignLink, $this->form())->assertForbidden();
        $this->travel(TeamInvitation::DAYS_TO_ACCEPT * 24 + 1)->hours();
        $this->post($link, $this->form())->assertForbidden();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_canceled_invitation_does_not_work(): void
    {
        $link = $this->link();
        $this->invitation->delete();

        $this->post($link, $this->form())->assertNotFound();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_logged_in_users_cannot_accept(): void
    {
        $user = User::factory()->create();
        $link = $this->link();

        $this->actingAs($user)->get($link)->assertOk()->assertSee('Log out')->assertDontSee('Create account');
        $this->post($link, $this->form())->assertRedirect();

        $this->assertDatabaseMissing('users', ['email' => 'grace@example.com']);
        $this->assertModelExists($this->invitation);
    }

    private function link(): string
    {
        return (new InviteToTeam('ada@example.com'))->toMail($this->invitation)->actionUrl;
    }

    /**
     * @return array<string, string>
     */
    private function form(): array
    {
        return [
            'name' => 'Grace Hopper',
            'password' => 'correct-horse-battery-staple',
            'password_confirmation' => 'correct-horse-battery-staple',
        ];
    }
}
