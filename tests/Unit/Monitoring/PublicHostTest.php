<?php

namespace Tests\Unit\Monitoring;

use App\Monitoring\BlockedAddressException;
use App\Monitoring\PublicHost;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicHostTest extends TestCase
{
    #[DataProvider('blockedHosts')]
    public function test_internal_hosts_are_blocked(string $host): void
    {
        $publicHost = $this->app->make(PublicHost::class);

        $this->expectException(BlockedAddressException::class);

        $publicHost->addresses($publicHost->normalize($host));
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function blockedHosts(): array
    {
        return [
            'loopback' => ['127.0.0.1'],
            'private 10/8' => ['10.1.2.3'],
            'private 172.16/12 (Docker)' => ['172.18.0.2'],
            'private 192.168/16' => ['192.168.1.1'],
            'cloud metadata' => ['169.254.169.254'],
            'carrier NAT' => ['100.64.0.1'],
            'unspecified' => ['0.0.0.0'],
            'multicast' => ['224.0.0.1'],
            'broadcast' => ['255.255.255.255'],
            'IPv6 loopback' => ['[::1]'],
            'IPv6 private' => ['[fd00::1]'],
            'IPv6 link-local' => ['[fe80::1]'],
            'IPv6 site-local' => ['[fec0::1]'],
            'IPv6 multicast' => ['[ff02::1]'],
            'IPv4 inside IPv6' => ['[::ffff:127.0.0.1]'],
            'IPv4 inside NAT64' => ['[64:ff9b::7f00:1]'],
            'IPv4 inside 6to4' => ['[2002:7f00:1::]'],
            'localhost' => ['localhost'],
            'localhost with a trailing dot' => ['LOCALHOST.'],
            'localhost subdomain' => ['app.localhost'],
            'decimal address' => ['2130706433'],
            'hexadecimal address' => ['0x7f000001'],
            'short address' => ['127.1'],
            'octal address' => ['0177.0.0.1'],
            'full-width digits' => ['１２７.０.０.１'],
            'percent-encoded' => ['%31%32%37.0.0.1'],
            'empty' => [''],
        ];
    }

    public function test_public_hosts_are_allowed(): void
    {
        $this->fakeDns(['example.com' => ['93.184.215.14', '2606:4700::1111']]);
        $publicHost = $this->app->make(PublicHost::class);

        $this->assertSame(['93.184.215.14', '2606:4700::1111'], $publicHost->addresses('example.com'));
        $this->assertSame(['8.8.8.8'], $publicHost->addresses('8.8.8.8'));
        $this->assertSame('example.com', $publicHost->normalize('Example.COM.'));
        $this->assertSame('xn--bcher-kva.example', $publicHost->normalize('bücher.example'));
    }

    public function test_a_host_is_blocked_when_any_of_its_addresses_is_internal(): void
    {
        $this->fakeDns(['mixed.test' => ['93.184.215.14', '127.0.0.1']]);

        $this->expectException(BlockedAddressException::class);

        $this->app->make(PublicHost::class)->addresses('mixed.test');
    }
}
