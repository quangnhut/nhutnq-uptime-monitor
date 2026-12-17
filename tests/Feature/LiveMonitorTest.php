<?php

namespace Tests\Feature;

use App\Events\MonitorStatusChanged;
use App\Jobs\CheckMonitor;
use App\Models\Monitor;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LiveMonitorTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_status_changes_are_broadcast(): void
    {
        Event::fake([MonitorStatusChanged::class]);
        $monitor = Monitor::factory()->create();
        $responses = Http::fakeSequence();

        $eventsAfterEachCheck = [];

        foreach ([200, 200, 500, 500, 500, 200] as $statusCode) {
            $responses->push('', $statusCode);
            CheckMonitor::dispatchSync($monitor->id);
            $eventsAfterEachCheck[] = Event::dispatched(MonitorStatusChanged::class)->count();
        }

        // Up at the 1st check, down at the 4th (second failure), up at the 6th.
        $this->assertSame([1, 1, 1, 2, 2, 3], $eventsAfterEachCheck);
        Event::assertDispatched(fn (MonitorStatusChanged $event) => $event->monitorId === $monitor->id
            && $event->broadcastOn()->name === "private-teams.{$monitor->team_id}");
    }

    public function test_only_team_members_can_listen(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'key',
            'broadcasting.connections.reverb.secret' => 'secret',
            'broadcasting.connections.reverb.app_id' => 'id',
        ]);
        require base_path('routes/channels.php');
        $team = Team::factory()->create();
        $subscribe = fn () => $this->postJson('/broadcasting/auth', [
            'socket_id' => '1.1',
            'channel_name' => "private-teams.{$team->id}",
        ]);

        $subscribe()->assertForbidden();

        $this->actingAs(User::factory()->create());
        $subscribe()->assertForbidden();

        $this->actingAs(User::factory()->hasAttached($team)->create());
        $subscribe()->assertOk()->assertJsonStructure(['auth']);
    }
}
