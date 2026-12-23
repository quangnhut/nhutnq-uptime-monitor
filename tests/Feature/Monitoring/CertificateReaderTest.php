<?php

namespace Tests\Feature\Monitoring;

use App\Monitoring\BlockedAddressException;
use App\Monitoring\CertificateException;
use App\Monitoring\CertificateReader;
use App\Monitoring\DnsResolver;
use App\Monitoring\PublicHost;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Uses a real TLS server, because the certificate comes from the handshake.
 */
class CertificateReaderTest extends TestCase
{
    private const DAYS_VALID = 10;

    private static Process $server;

    private static int $port = 0;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        // Port 0 lets the system choose a free port, which the server then prints.
        self::$server = new Process([PHP_BINARY, __DIR__.'/../../Fixtures/tls-server.php', (string) self::DAYS_VALID]);
        self::$server->setTimeout(60);
        self::$server->start();
        self::$server->waitUntil(function (string $type, string $output) {
            if (preg_match('#127\.0\.0\.1:(\d+)#', $output, $matches)) {
                self::$port = (int) $matches[1];
            }

            return self::$port !== 0;
        });
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop(0);

        parent::tearDownAfterClass();
    }

    public function test_reads_when_the_certificate_expires(): void
    {
        $expiresAt = $this->reader()->expiresAt('https://tls.test:'.self::$port.'/health', 5);

        $this->assertEqualsWithDelta(now()->addDays(self::DAYS_VALID)->timestamp, $expiresAt->timestamp, 60);
    }

    public function test_a_closed_port_cannot_be_read(): void
    {
        $this->expectException(CertificateException::class);

        $this->reader()->expiresAt('https://tls.test:1/', 5);
    }

    public function test_an_internal_address_is_never_reached(): void
    {
        $this->fakeDns(['internal.test' => ['10.0.0.5']]);

        $this->expectException(BlockedAddressException::class);

        (new CertificateReader(app(PublicHost::class)))->expiresAt('https://internal.test/', 5);
    }

    /**
     * A reader that may reach the local test server, which real checks never can.
     */
    private function reader(): CertificateReader
    {
        return new CertificateReader(new class(new DnsResolver) extends PublicHost
        {
            public function addresses(string $host): array
            {
                return ['127.0.0.1'];
            }
        });
    }
}
