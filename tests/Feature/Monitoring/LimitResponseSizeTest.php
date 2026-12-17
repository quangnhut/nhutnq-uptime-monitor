<?php

namespace Tests\Feature\Monitoring;

use App\Monitoring\LimitResponseSize;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Uses a real web server, because HTTP fakes never download a body.
 */
class LimitResponseSizeTest extends TestCase
{
    private const LIMIT = 1024 * 1024;

    private static Process $server;

    private static string $baseUrl = '';

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        // Port 0 lets the system choose a free port, which the server then prints.
        self::$server = new Process([PHP_BINARY, '-S', '127.0.0.1:0', __DIR__.'/../../Fixtures/web-server.php']);
        self::$server->setTimeout(60);
        self::$server->start();
        self::$server->waitUntil(function (string $type, string $output) {
            if (preg_match('#http://127\.0\.0\.1:\d+#', $output, $matches)) {
                self::$baseUrl = $matches[0];
            }

            return self::$baseUrl !== '';
        });
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop(0);

        parent::tearDownAfterClass();
    }

    public function test_a_small_response_is_complete(): void
    {
        $this->assertSame('small', $this->fetch('/small')->body());
    }

    public function test_a_large_response_is_cut_off_but_keeps_its_status(): void
    {
        foreach (['/large' => 200, '/large-error' => 503] as $path => $status) {
            $response = $this->fetch($path);

            $this->assertSame($status, $response->status());
            // cURL reports progress between batches of reads, so it can overshoot a little.
            $this->assertLessThan(10 * self::LIMIT, strlen($response->body()));
        }
    }

    public function test_a_large_redirect_is_still_followed(): void
    {
        $this->assertSame('small', $this->fetch('/large-redirect')->body());
    }

    public function test_a_compressed_response_is_not_expanded(): void
    {
        $this->assertLessThan(self::LIMIT, strlen($this->fetch('/gzip')->body()));
    }

    public function test_other_transfer_errors_are_still_errors(): void
    {
        $this->expectException(ConnectionException::class);

        $this->fetch('/broken');
    }

    private function fetch(string $path): Response
    {
        return Http::timeout(10)->withMiddleware(new LimitResponseSize(self::LIMIT))->get(self::$baseUrl.$path);
    }
}
