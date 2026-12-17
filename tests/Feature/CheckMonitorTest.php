<?php

namespace Tests\Feature;

use App\Enums\MonitorStatus;
use App\Jobs\CheckMonitor;
use App\Models\Incident;
use App\Models\Monitor;
use GuzzleHttp\Exception\ResponseException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckMonitorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    public function test_a_successful_check_is_saved_and_marks_the_monitor_up(): void
    {
        $monitor = Monitor::factory()->create();

        $this->runChecks($monitor, 200);

        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === $monitor->url);

        $check = $monitor->checks()->sole();
        $this->assertTrue($check->is_success);
        $this->assertSame(200, $check->status_code);
        $this->assertNotNull($check->response_ms);
        $this->assertNull($check->error);

        $this->assertMonitor($monitor, MonitorStatus::Up, failures: 0);
        $this->assertDatabaseEmpty('incidents');
    }

    public function test_one_failure_does_not_open_an_incident(): void
    {
        $monitor = Monitor::factory()->up()->create();

        $this->runChecks($monitor, 500);

        $check = $monitor->checks()->sole();
        $this->assertFalse($check->is_success);
        $this->assertSame(500, $check->status_code);
        $this->assertNotEmpty($check->error);

        $this->assertMonitor($monitor, MonitorStatus::Up, failures: 1);
        $this->assertDatabaseEmpty('incidents');
    }

    public function test_two_failures_in_a_row_open_one_incident(): void
    {
        $monitor = Monitor::factory()->up()->create();

        $this->runChecks($monitor, 500, 500);

        $this->assertMonitor($monitor, MonitorStatus::Down, failures: 2);
        $incident = $monitor->incidents()->sole();
        $this->assertNull($incident->resolved_at);
        $this->assertNotEmpty($incident->cause);
    }

    public function test_five_failures_in_a_row_still_have_one_incident(): void
    {
        $monitor = Monitor::factory()->up()->create();

        $this->runChecks($monitor, 500, 500, 500, 500, 500);

        $this->assertMonitor($monitor, MonitorStatus::Down, failures: 5);
        $this->assertDatabaseCount('checks', 5);
        $this->assertDatabaseCount('incidents', 1);
    }

    public function test_a_success_between_failures_resets_the_count(): void
    {
        $monitor = Monitor::factory()->up()->create();

        $this->runChecks($monitor, 500, 200, 500);

        $this->assertMonitor($monitor, MonitorStatus::Up, failures: 1);
        $this->assertDatabaseEmpty('incidents');
    }

    public function test_a_success_after_down_resolves_the_incident(): void
    {
        $monitor = Monitor::factory()->down()->create();
        $incident = Incident::factory()->for($monitor)->create();

        $this->runChecks($monitor, 200);

        $this->assertMonitor($monitor, MonitorStatus::Up, failures: 0);
        $this->assertNotNull($incident->fresh()->resolved_at);
        $this->assertDatabaseCount('incidents', 1);
    }

    public function test_a_second_outage_opens_a_second_incident(): void
    {
        $monitor = Monitor::factory()->up()->create();

        $this->runChecks($monitor, 500, 500, 200, 500, 500);

        $this->assertMonitor($monitor, MonitorStatus::Down, failures: 2);
        $this->assertSame(2, $monitor->incidents()->count());
        $this->assertSame(1, $monitor->incidents()->whereNull('resolved_at')->count());
    }

    public function test_a_timeout_counts_as_a_failure(): void
    {
        $monitor = Monitor::factory()->up()->create();
        Http::fake(['*' => Http::failedConnection('Operation timed out')]);

        CheckMonitor::dispatchSync($monitor->id);

        $check = $monitor->checks()->sole();
        $this->assertFalse($check->is_success);
        $this->assertNull($check->status_code);
        $this->assertStringContainsString('timed out', $check->error);
        $this->assertMonitor($monitor, MonitorStatus::Up, failures: 1);
    }

    public function test_an_error_response_that_is_cut_off_counts_as_a_failure(): void
    {
        $monitor = Monitor::factory()->up()->create();
        // Invalid UTF-8, like a compressed page: PostgreSQL refuses to store it.
        Http::fake(fn (Request $request) => Create::rejectionFor(
            new ResponseException('Cut off', $request->toPsrRequest(), new Response(503, [], "\x1f\x8b\xff")),
        ));

        CheckMonitor::dispatchSync($monitor->id);

        $check = $monitor->checks()->sole();
        $this->assertFalse($check->is_success);
        $this->assertSame(503, $check->status_code);
        $this->assertNotEmpty($check->error);
        $this->assertMonitor($monitor, MonitorStatus::Up, failures: 1);
    }

    public function test_the_expected_status_decides_what_counts_as_success(): void
    {
        $monitor = Monitor::factory()->create(['expected_status' => 401]);

        $this->runChecks($monitor, 401);
        $this->assertMonitor($monitor, MonitorStatus::Up, failures: 0);
    }

    public function test_a_2xx_response_other_than_the_expected_status_is_a_failure(): void
    {
        $monitor = Monitor::factory()->up()->create(['expected_status' => 200]);

        $this->runChecks($monitor, 204);

        $this->assertMonitor($monitor, MonitorStatus::Up, failures: 1);
    }

    public function test_the_request_uses_the_monitors_timeout(): void
    {
        $monitor = Monitor::factory()->create(['timeout_seconds' => 7]);
        $timeout = null;
        Http::fake(function (Request $request, array $options) use (&$timeout) {
            $timeout = $options['timeout'];

            return Http::response();
        });

        CheckMonitor::dispatchSync($monitor->id);

        $this->assertEquals(7, $timeout);
    }

    public function test_the_request_is_sent_before_the_transaction_starts(): void
    {
        $monitor = Monitor::factory()->create();
        $levelBefore = DB::transactionLevel();
        $levelDuringRequest = null;
        Http::fake(function () use (&$levelDuringRequest) {
            $levelDuringRequest = DB::transactionLevel();

            return Http::response();
        });

        CheckMonitor::dispatchSync($monitor->id);

        $this->assertSame($levelBefore, $levelDuringRequest, 'A slow website must not hold a database lock.');
    }

    public function test_the_monitor_is_locked_while_it_is_updated(): void
    {
        $monitor = Monitor::factory()->create();
        DB::enableQueryLog();

        $this->runChecks($monitor, 200);

        $locks = array_filter(
            array_column(DB::getQueryLog(), 'query'),
            fn (string $sql) => str_contains($sql, '"monitors"') && str_ends_with($sql, 'for update'),
        );
        $this->assertNotEmpty($locks, 'Use lockForUpdate() so two workers cannot count the same failure.');
    }

    public function test_a_paused_monitor_is_not_checked(): void
    {
        $monitor = Monitor::factory()->paused()->create();
        Http::fake();

        CheckMonitor::dispatchSync($monitor->id);

        Http::assertNothingSent();
        $this->assertDatabaseEmpty('checks');
    }

    public function test_a_monitor_deleted_before_the_job_runs_is_ignored(): void
    {
        $monitor = Monitor::factory()->create();
        $monitor->delete();
        Http::fake();

        CheckMonitor::dispatchSync($monitor->id);

        Http::assertNothingSent();
        $this->assertDatabaseEmpty('checks');
    }

    public function test_a_monitor_deleted_during_the_request_is_ignored(): void
    {
        $monitor = Monitor::factory()->create();
        Http::fake(function () use ($monitor) {
            $monitor->delete();

            return Http::response();
        });

        CheckMonitor::dispatchSync($monitor->id);

        $this->assertDatabaseEmpty('checks');
    }

    /**
     * Run one check for each status code the website should answer with.
     */
    private function runChecks(Monitor $monitor, int ...$statusCodes): void
    {
        $responses = Http::fakeSequence();

        foreach ($statusCodes as $statusCode) {
            $responses->push('', $statusCode);
        }

        foreach ($statusCodes as $statusCode) {
            CheckMonitor::dispatchSync($monitor->id);
        }
    }

    private function assertMonitor(Monitor $monitor, MonitorStatus $status, int $failures): void
    {
        $monitor->refresh();

        $this->assertSame($status, $monitor->status);
        $this->assertSame($failures, $monitor->consecutive_failures);
    }
}
