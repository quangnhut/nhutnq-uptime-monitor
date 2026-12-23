<?php

namespace Tests;

use App\Monitoring\CertificateException;
use App\Monitoring\CertificateReader;
use App\Monitoring\DnsResolver;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeDns();
        $this->fakeCertificate(null);
    }

    /**
     * Answer DNS lookups without the network. Hosts not listed get a public address.
     *
     * @param  array<string, array<int, string>>  $hosts
     */
    protected function fakeDns(array $hosts = []): void
    {
        $this->app->instance(DnsResolver::class, new class($hosts) extends DnsResolver
        {
            /**
             * @param  array<string, array<int, string>>  $hosts
             */
            public function __construct(private array $hosts) {}

            public function addresses(string $host): array
            {
                return $this->hosts[$host] ?? ['93.184.215.14'];
            }
        });
    }

    /**
     * Answer certificate reads without the network. Null means it cannot be read.
     */
    protected function fakeCertificate(?CarbonInterface $expiresAt): void
    {
        $this->app->instance(CertificateReader::class, new class($expiresAt) extends CertificateReader
        {
            public function __construct(private ?CarbonInterface $expiresAt) {}

            public function expiresAt(string $url, int $timeoutSeconds): CarbonImmutable
            {
                return $this->expiresAt?->toImmutable() ?? throw new CertificateException('Could not connect.');
            }
        });
    }
}
