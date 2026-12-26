<?php

namespace Tests\Feature;

use App\Enums\TeamRole;
use App\Models\Check;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitorDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Monitor $monitor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-01-31 12:30:00');
        $this->user = User::factory()->create();
        $team = Team::factory()->hasAttached($this->user, ['role' => TeamRole::Owner])->create();
        $this->monitor = Monitor::factory()->for($team)->create([
            'name' => 'Our shop',
            'url' => 'https://shop.example.com/health',
            'status' => 'up',
        ]);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get("/monitors/{$this->monitor->id}")->assertRedirect('/login');
    }

    public function test_another_teams_monitor_cannot_be_viewed(): void
    {
        $theirs = Monitor::factory()->create();

        $this->actingAs($this->user)->get("/monitors/{$theirs->id}")->assertForbidden();
    }

    public function test_a_member_without_the_owner_role_can_view_the_monitor(): void
    {
        $member = User::factory()->hasAttached($this->monitor->team, ['role' => TeamRole::Member])->create();

        $this->actingAs($member)->get("/monitors/{$this->monitor->id}")->assertOk();
    }

    public function test_the_list_links_to_the_monitor(): void
    {
        $this->actingAs($this->user)->get('/monitors')->assertSee(route('monitors.show', $this->monitor), false);
    }

    public function test_the_page_shows_the_monitor_and_its_uptime(): void
    {
        $checks = fn (int $count) => Check::factory()->count($count)->for($this->monitor);
        $checks(3)->create(['checked_at' => now()->subHour()]);
        $checks(1)->failed()->create(['checked_at' => now()->subDays(3)]);

        // 24 hours: 3 of 3. 7 days and 30 days: 3 of 4.
        $this->actingAs($this->user)->get("/monitors/{$this->monitor->id}")
            ->assertOk()
            ->assertSeeInOrder(['Our shop', 'https://shop.example.com/health', 'Up'])
            ->assertSeeInOrder(['24 hours', '100%', '7 days', '75.00%', '30 days', '75.00%']);
    }

    public function test_a_monitor_without_checks_shows_no_data(): void
    {
        $this->actingAs($this->user)->get("/monitors/{$this->monitor->id}")
            ->assertOk()
            ->assertSeeInOrder(['24 hours', 'No data'])
            ->assertSee('No checks yet.');
    }

    public function test_recent_checks_are_listed_newest_first_with_their_errors(): void
    {
        Check::factory()->for($this->monitor)->create(['checked_at' => now()->subMinutes(2), 'response_ms' => 321]);
        Check::factory()->for($this->monitor)->failed()->create([
            'checked_at' => now()->subMinute(),
            'error' => 'Connection timed out',
        ]);

        $this->actingAs($this->user)->get("/monitors/{$this->monitor->id}")
            ->assertSeeInOrder(['2026-01-31 19:29', 'Connection timed out', '2026-01-31 19:28', '321 ms']);
    }

    public function test_incidents_are_listed_with_their_cause_and_duration(): void
    {
        Incident::factory()->for($this->monitor)->resolved()->create([
            'started_at' => now()->subDays(2),
            'resolved_at' => now()->subDays(2)->addMinutes(5),
            'cause' => 'Unexpected status code 503',
        ]);
        Incident::factory()->for($this->monitor)->create(['started_at' => now()->subMinutes(10), 'cause' => 'DNS failure']);

        $this->actingAs($this->user)->get("/monitors/{$this->monitor->id}")
            ->assertSeeInOrder(['Ongoing', 'DNS failure', '5 minutes', 'Unexpected status code 503']);
    }

    public function test_response_times_are_averaged_per_hour_and_failed_hours_are_marked(): void
    {
        Check::factory()->for($this->monitor)->create(['checked_at' => '2026-01-31 10:05:00', 'response_ms' => 100]);
        Check::factory()->for($this->monitor)->create(['checked_at' => '2026-01-31 10:45:00', 'response_ms' => 300]);
        Check::factory()->for($this->monitor)->failed()->create(['checked_at' => '2026-01-31 11:10:00', 'response_ms' => 50]);

        $this->actingAs($this->user)->get("/monitors/{$this->monitor->id}")
            ->assertSeeInOrder(['17:00', '200 ms', '0 of 2 failed', '18:00', '50 ms', '1 of 1 failed', '19:00', 'No checks']);
    }
}
