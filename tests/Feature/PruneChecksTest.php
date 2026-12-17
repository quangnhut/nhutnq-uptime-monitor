<?php

namespace Tests\Feature;

use App\Models\Check;
use App\Models\Incident;
use App\Models\Monitor;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PruneChecksTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_checks_older_than_31_days_are_deleted(): void
    {
        $this->travelTo('2026-03-01 03:00:00');
        $active = Monitor::factory()->create();
        $paused = Monitor::factory()->paused()->create();

        $kept = [];
        foreach ([$active, $paused] as $monitor) {
            Check::factory()->for($monitor)->create(['checked_at' => now()->subDays(31)->subSecond()]);
            $kept[] = Check::factory()->for($monitor)->create(['checked_at' => now()->subDays(31)])->id;
            $kept[] = Check::factory()->for($monitor)->create(['checked_at' => now()])->id;
        }

        $this->artisan('checks:prune')->expectsOutput('Deleted 2 old checks.')->assertSuccessful();

        $this->assertEqualsCanonicalizing($kept, Check::pluck('id')->all());
    }

    public function test_old_incidents_are_kept(): void
    {
        $incident = Incident::factory()->resolved()->create(['started_at' => now()->subYear()]);

        $this->artisan('checks:prune')->assertSuccessful();

        $this->assertModelExists($incident);
    }

    public function test_the_command_is_scheduled_every_day(): void
    {
        $event = collect($this->app->make(Schedule::class)->events())
            ->sole(fn ($event) => str_contains($event->command, 'checks:prune'));

        $this->assertSame('0 3 * * *', $event->expression);
    }
}
