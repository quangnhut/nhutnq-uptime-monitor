<?php

namespace Tests\Feature;

use App\Models\AlertChannel;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AlertChannelTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->user = User::factory()->create();
        $this->team = Team::factory()->hasAttached($this->user)->create();
    }

    public function test_guests_cannot_reach_alert_channels(): void
    {
        $this->get('/alert-channels')->assertRedirect('/login');
        $this->post('/alert-channels', ['email' => 'ops@example.com'])->assertRedirect('/login');
    }

    public function test_the_list_shows_only_the_teams_addresses(): void
    {
        AlertChannel::factory()->for($this->team)->create(['config' => ['email' => 'ours@example.com']]);
        AlertChannel::factory()->create(['config' => ['email' => 'theirs@example.com']]);

        $this->actingAs($this->user)->get('/alert-channels')
            ->assertOk()
            ->assertSee('ours@example.com')
            ->assertDontSee('theirs@example.com');
    }

    public function test_an_added_address_is_stored_encrypted(): void
    {
        $this->actingAs($this->user)
            ->post('/alert-channels', ['email' => 'ops@example.com'])
            ->assertRedirect('/alert-channels');

        $this->assertSame(['email' => 'ops@example.com'], $this->team->alertChannels()->sole()->config);
        $this->assertStringNotContainsString('ops@', DB::table('alert_channels')->value('config'));
    }

    public function test_invalid_and_duplicate_addresses_are_rejected(): void
    {
        AlertChannel::factory()->for($this->team)->create(['config' => ['email' => 'ops@example.com']]);

        foreach (['', 'not-an-email', 'OPS@example.com'] as $email) {
            $this->actingAs($this->user)
                ->post('/alert-channels', ['email' => $email])
                ->assertSessionHasErrors('email');
        }

        $this->assertDatabaseCount('alert_channels', 1);
    }

    public function test_only_team_members_can_remove_an_address(): void
    {
        $ours = AlertChannel::factory()->for($this->team)->create();
        $theirs = AlertChannel::factory()->create();

        $this->actingAs($this->user)->delete("/alert-channels/{$ours->id}")->assertRedirect('/alert-channels');
        $this->delete("/alert-channels/{$theirs->id}")->assertForbidden();

        $this->assertModelMissing($ours);
        $this->assertModelExists($theirs);
    }
}
