<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Notifications\InviteToTeam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TeamInvitationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
        $this->user = User::factory()->create(['name' => 'BUY NOW', 'email' => 'ada@example.com']);
        $this->team = Team::factory()->hasAttached($this->user, ['role' => 'member'])->create(['name' => 'BUY NOW']);
    }

    public function test_guests_cannot_invite(): void
    {
        $this->post('/team-invitations', ['email' => 'grace@example.com'])->assertRedirect('/login');

        $this->assertDatabaseEmpty('team_invitations');
    }

    public function test_any_member_can_invite_a_new_address(): void
    {
        $this->invite('grace@example.com')->assertRedirect('/team-members');

        $invitation = $this->team->invitations()->sole();
        $this->assertSame('grace@example.com', $invitation->email);
        Notification::assertSentToTimes($invitation, InviteToTeam::class, 1);
        $this->get('/team-members')->assertSee('grace@example.com')->assertSee('Invited');
    }

    public function test_people_who_have_an_account_cannot_be_invited(): void
    {
        User::factory()->create(['email' => 'grace@example.com']);

        $this->invite('Grace@example.com')->assertSessionHasErrors('email');

        $this->assertDatabaseEmpty('team_invitations');
        Notification::assertNothingSent();
    }

    public function test_invalid_and_duplicate_addresses_are_rejected(): void
    {
        TeamInvitation::factory()->for($this->team)->create(['email' => 'grace@example.com']);

        foreach (['', 'not-an-email', 'GRACE@example.com'] as $email) {
            $this->invite($email)->assertSessionHasErrors('email');
        }

        $this->assertDatabaseCount('team_invitations', 1);
    }

    public function test_another_team_can_invite_the_same_address(): void
    {
        TeamInvitation::factory()->create(['email' => 'grace@example.com']);

        $this->invite('grace@example.com')->assertSessionHasNoErrors();

        $this->assertDatabaseCount('team_invitations', 2);
    }

    public function test_the_email_contains_nothing_that_a_spammer_can_choose(): void
    {
        $this->invite('grace@example.com');
        $invitation = $this->team->invitations()->sole();

        $mail = Notification::sent($invitation, InviteToTeam::class)->sole()->toMail($invitation)->render();

        $this->assertStringContainsString('ada@example.com', $mail);
        $this->assertStringNotContainsString('BUY NOW', $mail);
    }

    public function test_one_address_gets_at_most_three_invitations_a_day(): void
    {
        foreach (range(1, 3) as $ignored) {
            $this->invite('victim@example.com')->assertSessionHasNoErrors();
            $this->team->invitations()->delete();
        }

        $this->invite('Victim@example.com')->assertSessionHasErrors('email');
        $this->assertDatabaseEmpty('team_invitations');

        $this->travel(25)->hours();
        $this->invite('victim@example.com')->assertSessionHasNoErrors();
    }

    public function test_a_team_can_send_at_most_twenty_invitations_a_day(): void
    {
        foreach (range(1, 20) as $number) {
            $this->travel(10)->seconds();
            $this->invite("person{$number}@example.com")->assertSessionHasNoErrors();
        }

        $this->travel(1)->minutes();
        $this->invite('person21@example.com')->assertSessionHasErrors('email');
        $this->assertDatabaseCount('team_invitations', 20);
    }

    public function test_any_member_can_cancel_an_invitation(): void
    {
        $invitation = TeamInvitation::factory()->for($this->team)->create();

        $this->actingAs($this->user)->delete("/team-invitations/{$invitation->id}")->assertRedirect('/team-members');

        $this->assertModelMissing($invitation);
    }

    public function test_invitations_of_another_team_cannot_be_canceled(): void
    {
        $theirs = TeamInvitation::factory()->create();

        $this->actingAs($this->user)->delete("/team-invitations/{$theirs->id}")->assertForbidden();

        $this->assertModelExists($theirs);
    }

    public function test_expired_invitations_are_marked(): void
    {
        TeamInvitation::factory()->for($this->team)->create(['created_at' => now()->subDays(TeamInvitation::DAYS_TO_ACCEPT + 1)]);

        $this->actingAs($this->user)->get('/team-members')->assertSee('Expired');
    }

    private function invite(string $email)
    {
        return $this->actingAs($this->user)->post('/team-invitations', ['email' => $email]);
    }
}
