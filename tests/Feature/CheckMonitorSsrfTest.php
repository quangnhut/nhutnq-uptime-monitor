<?php

namespace Tests\Feature;

use App\Jobs\CheckMonitor;
use App\Models\Check;
use App\Models\Monitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckMonitorSsrfTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_internal_address_is_never_requested(): void
    {
        $this->fakeDns(['internal.test' => ['10.0.0.5']]);
        Http::fake();

        $check = $this->check('http://internal.test');

        Http::assertNothingSent();
        $this->assertFalse($check->is_success);
        $this->assertSame('This address is not allowed.', $check->error);
    }

    public function test_a_scheme_other_than_http_is_never_requested(): void
    {
        Http::fake();

        $check = $this->check('ftp://example.com');

        Http::assertNothingSent();
        $this->assertFalse($check->is_success);
    }

    public function test_a_redirect_to_an_internal_address_is_not_followed(): void
    {
        $this->fakeDns(['internal.test' => ['10.0.0.5']]);
        Http::fake(['public.test' => Http::response('', 302, ['Location' => 'http://internal.test/secret'])]);

        $check = $this->check('https://public.test');

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'internal.test'));
        $this->assertFalse($check->is_success);
        $this->assertSame('This address is not allowed.', $check->error);
    }

    public function test_a_redirect_to_a_public_address_is_followed(): void
    {
        Http::fake([
            'public.test' => Http::response('', 301, ['Location' => 'https://www.public.test/']),
            'www.public.test/*' => Http::response(),
        ]);

        $this->assertTrue($this->check('https://public.test')->is_success);
    }

    public function test_the_connection_is_pinned_to_the_checked_addresses(): void
    {
        $this->fakeDns(['public.test' => ['93.184.215.14', '2606:4700::1111']]);
        $curl = null;
        Http::fake(function (Request $request, array $options) use (&$curl) {
            $curl = $options['curl'];

            return Http::response();
        });

        $this->check('https://public.test:8443/health');

        $this->assertSame(['public.test:8443:93.184.215.14,2606:4700::1111'], $curl[CURLOPT_RESOLVE]);
    }

    public function test_a_domain_that_does_not_resolve_is_a_failed_check(): void
    {
        $this->fakeDns(['nope.test' => []]);
        Http::fake();

        $check = $this->check('https://nope.test');

        $this->assertFalse($check->is_success);
        $this->assertSame('Could not resolve host: nope.test', $check->error);
    }

    public function test_the_timeout_covers_the_whole_redirect_chain(): void
    {
        $timeouts = [];
        Http::fake(function (Request $request, array $options) use (&$timeouts) {
            $timeouts[] = $options['timeout'];
            usleep(20_000);

            return count($timeouts) === 1
                ? Http::response('', 302, ['Location' => 'https://www.public.test'])
                : Http::response();
        });

        $this->check('https://public.test');

        $this->assertCount(2, $timeouts);
        $this->assertLessThanOrEqual($timeouts[0] - 0.02, $timeouts[1]);
    }

    private function check(string $url): Check
    {
        $monitor = Monitor::factory()->create(['url' => $url]);

        CheckMonitor::dispatchSync($monitor->id);

        return $monitor->checks()->sole();
    }
}
