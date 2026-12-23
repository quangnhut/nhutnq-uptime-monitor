<?php

namespace Tests\Feature;

use App\Enums\TeamRole;
use App\Models\Membership;
use App\Models\Monitor;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamMemberTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $member;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->owner = User::factory()->create(['name' => 'Ada Owner']);
        $this->member = User::factory()->create(['name' => 'Grace Member']);
        $this->team = Team::factory()
            ->hasAttached($this->owner, ['role' => TeamRole::Owner])
            ->hasAttached($this->member, ['role' => TeamRole::Member])
            ->create();
    }

    public function test_guests_cannot_see_the_team(): void
    {
        $this->get('/team-members')->assertRedirect('/login');
    }

    public function test_the_page_shows_only_the_teams_members_and_invitations(): void
    {
        TeamInvitation::factory()->for($this->team)->create(['email' => 'invited@example.com']);
        $stranger = User::factory()->create(['name' => 'Stranger']);
        Team::factory()->hasAttached($stranger)->create();
        TeamInvitation::factory()->create(['email' => 'theirs@example.com']);

        $this->actingAs($this->member)->get('/team-members')
            ->assertOk()
            ->assertSee('Ada Owner')
            ->assertSee('Grace Member')
            ->assertSee('invited@example.com')
            ->assertDontSee('Stranger')
            ->assertDontSee('theirs@example.com');
    }

    public function test_names_are_escaped(): void
    {
        $this->member->update(['name' => '<script>alert(1)</script>']);

        $this->actingAs($this->owner)->get('/team-members')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_the_owner_can_remove_a_member_who_then_gets_a_team_of_their_own(): void
    {
        $monitor = Monitor::factory()->for($this->team)->create();

        $this->actingAs($this->owner)->delete("/team-members/{$this->membership($this->member)->id}")
            ->assertRedirect('/team-members');

        $this->assertFalse($this->team->users()->whereKey($this->member)->exists());
        $ownTeam = $this->member->teams()->sole();
        $this->assertSame(TeamRole::Owner, $ownTeam->pivot->role);
        $this->assertSame(1, $ownTeam->alertChannels()->confirmed()->count());
        $this->actingAs($this->member)->get("/monitors/{$monitor->id}")->assertForbidden();
        $this->get('/monitors')->assertOk();
    }

    public function test_members_cannot_remove_anyone(): void
    {
        $other = User::factory()->create();
        $this->team->users()->attach($other, ['role' => TeamRole::Member]);

        foreach ([$this->owner, $other] as $user) {
            $this->actingAs($this->member)->delete("/team-members/{$this->membership($user)->id}")->assertForbidden();
        }

        $this->assertSame(3, $this->team->users()->count());
    }

    public function test_the_owner_cannot_be_removed(): void
    {
        $this->actingAs($this->owner)->delete("/team-members/{$this->membership($this->owner)->id}")->assertForbidden();

        $this->assertTrue($this->team->users()->whereKey($this->owner)->exists());
    }

    public function test_owners_cannot_remove_members_of_another_team(): void
    {
        $stranger = User::factory()->create();
        $theirs = Team::factory()->hasAttached($stranger, ['role' => TeamRole::Member])->create();
        $membership = Membership::where('team_id', $theirs->id)->sole();

        $this->actingAs($this->owner)->delete("/team-members/{$membership->id}")->assertForbidden();

        $this->assertModelExists($membership);
    }

    public function test_only_the_owner_sees_remove_buttons(): void
    {
        $this->actingAs($this->owner)->get('/team-members')->assertSee('Remove Grace Member');
        $this->actingAs($this->member)->get('/team-members')->assertDontSee('Remove');
    }

    private function membership(User $user): Membership
    {
        return Membership::where('team_id', $this->team->id)->where('user_id', $user->id)->sole();
    }
}
