<?php

namespace Tests\Feature;

use App\Enums\MonitorStatus;
use App\Enums\TeamRole;
use App\Models\Check;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitorSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_monitor_is_pending_and_due_immediately(): void
    {
        $monitor = Team::factory()->create()->monitors()->create([
            'name' => 'Example',
            'url' => 'https://example.com',
        ]);

        $this->assertSame(MonitorStatus::Pending, $monitor->status);
        $this->assertEquals($monitor->getAttributes(), array_intersect_key(
            $monitor->fresh()->getAttributes(),
            $monitor->getAttributes(),
        ));
        $this->assertNotNull($monitor->fresh()->next_check_at);
    }

    public function test_a_monitor_cannot_have_two_open_incidents(): void
    {
        $monitor = Monitor::factory()->down()->create();
        Incident::factory()->for($monitor)->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Incident::factory()->for($monitor)->create();
    }

    public function test_a_monitor_can_open_a_new_incident_after_earlier_ones_are_resolved(): void
    {
        $monitor = Monitor::factory()->down()->create();
        Incident::factory()->count(2)->for($monitor)->resolved()->create();
        $open = Incident::factory()->for($monitor)->create();

        $this->assertTrue($monitor->openIncident->is($open));
        $this->assertCount(3, $monitor->incidents);
    }

    public function test_team_membership_has_a_role(): void
    {
        $user = User::factory()->create();
        $team = Team::factory()->hasAttached($user, ['role' => TeamRole::Owner])->create();

        $this->assertTrue($user->teams->sole()->is($team));
        $this->assertSame(TeamRole::Owner, $team->users->sole()->pivot->role);
    }

    public function test_a_user_cannot_join_the_same_team_twice(): void
    {
        $user = User::factory()->create();
        $team = Team::factory()->hasAttached($user)->create();

        $this->expectException(UniqueConstraintViolationException::class);

        $team->users()->attach($user);
    }

    public function test_deleting_a_team_deletes_its_monitoring_data(): void
    {
        $monitor = Monitor::factory()->create();
        Check::factory()->for($monitor)->create();
        Check::factory()->for($monitor)->failed()->create();
        Incident::factory()->for($monitor)->create();

        $monitor->team->delete();

        $this->assertDatabaseEmpty('monitors');
        $this->assertDatabaseEmpty('checks');
        $this->assertDatabaseEmpty('incidents');
    }
}
