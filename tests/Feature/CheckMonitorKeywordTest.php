<?php

namespace Tests\Feature;

use App\Jobs\CheckMonitor;
use App\Models\Check;
use App\Models\Monitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckMonitorKeywordTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_page_with_the_keyword_in_any_case_succeeds(): void
    {
        foreach (['<h1>Welcome to Ünïcode</h1>', 'WELCOME TO ÜNÏCODE'] as $body) {
            $this->assertTrue($this->check('welcome to ünïcode', $body)->is_success);
        }
    }

    public function test_a_page_without_the_keyword_fails(): void
    {
        $check = $this->check('Welcome', '<h1>Database error</h1>');

        $this->assertFalse($check->is_success);
        $this->assertSame(200, $check->status_code);
        $this->assertSame('The page does not contain "Welcome"', $check->error);
    }

    public function test_a_compressed_page_is_searched(): void
    {
        $check = $this->check('Welcome', gzencode('<h1>Welcome</h1>'), ['Content-Encoding' => 'gzip']);

        $this->assertTrue($check->is_success);
    }

    public function test_a_page_with_unreadable_compression_fails(): void
    {
        $check = $this->check('Welcome', '...', ['Content-Encoding' => 'br']);

        $this->assertFalse($check->is_success);
        $this->assertSame('The page is compressed in a way that cannot be searched for the keyword', $check->error);
    }

    public function test_a_wrong_status_is_reported_before_the_keyword(): void
    {
        $check = $this->check('Welcome', 'Not found', status: 404);

        $this->assertSame('Expected status 200, got 404', $check->error);
    }

    public function test_without_a_keyword_the_body_does_not_matter(): void
    {
        $this->assertTrue($this->check(null, '<h1>Database error</h1>')->is_success);
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function check(?string $keyword, string $body, array $headers = [], int $status = 200): Check
    {
        $monitor = Monitor::factory()->create(['keyword' => $keyword]);
        Http::fake(['*' => Http::response($body, $status, $headers)]);

        CheckMonitor::dispatchSync($monitor->id);

        return $monitor->checks()->sole();
    }
}
