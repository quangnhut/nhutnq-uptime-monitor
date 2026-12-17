<?php

namespace Tests\Feature;

use App\Jobs\CheckMonitor;
use App\Models\Monitor;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DispatchDueChecksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->travelTo('2026-01-01 12:00:01');
    }

    public function test_a_due_monitor_is_queued_once_and_scheduled_again(): void
    {
        $monitor = Monitor::factory()->create(['interval_seconds' => 300]);

        $this->artisan('monitors:dispatch-checks')->assertSuccessful();
        $this->artisan('monitors:dispatch-checks')->assertSuccessful();

        Queue::assertPushedTimes(CheckMonitor::class, 1);
        Queue::assertPushed(fn (CheckMonitor $job) => $job->monitorId === $monitor->id);
        $this->assertSame('2026-01-01 12:05:00', $monitor->fresh()->next_check_at->toDateTimeString());
    }

    public function test_monitors_that_are_paused_or_not_due_are_skipped(): void
    {
        Monitor::factory()->paused()->create();
        Monitor::factory()->create(['next_check_at' => now()->addSecond()]);

        $this->artisan('monitors:dispatch-checks')->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_a_one_minute_monitor_is_queued_every_minute_even_if_a_run_starts_late(): void
    {
        Monitor::factory()->create(['interval_seconds' => 60]);

        foreach (['12:00:03', '12:01:00', '12:02:01', '12:03:00'] as $time) {
            $this->travelTo("2026-01-01 {$time}");
            $this->artisan('monitors:dispatch-checks')->assertSuccessful();
        }

        Queue::assertPushedTimes(CheckMonitor::class, 4);
    }

    public function test_an_overdue_monitor_is_queued_once_after_downtime(): void
    {
        Monitor::factory()->create(['next_check_at' => now()->subDay()]);

        $this->artisan('monitors:dispatch-checks')->assertSuccessful();
        $this->artisan('monitors:dispatch-checks')->assertSuccessful();

        Queue::assertPushedTimes(CheckMonitor::class, 1);
    }

    public function test_a_monitor_claimed_by_an_overlapping_run_is_not_queued_again(): void
    {
        Monitor::factory()->create();
        // Another run claims the monitor right after this run has loaded it.
        Monitor::retrieved(fn () => DB::table('monitors')->update(['next_check_at' => now()->addMinute()]));

        $this->artisan('monitors:dispatch-checks')->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_the_command_is_scheduled_every_minute(): void
    {
        $event = collect($this->app->make(Schedule::class)->events())
            ->sole(fn ($event) => str_contains($event->command, 'monitors:dispatch-checks'));

        $this->assertSame('* * * * *', $event->expression);
        $this->assertFalse($event->withoutOverlapping, 'A leftover lock would stop all checks.');
    }
}
