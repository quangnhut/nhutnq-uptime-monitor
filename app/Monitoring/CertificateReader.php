<?php

namespace App\Monitoring;

use Carbon\CarbonImmutable;

/**
 * Reads when the TLS certificate of an https URL expires.
 *
 * It does not verify the certificate: regular checks fail on an invalid one, and
 * reading the date of an untrusted certificate is harmless.
 */
class CertificateReader
{
    public function __construct(private PublicHost $publicHost) {}

    /**
     * @throws BlockedAddressException
     * @throws CertificateException
     */
    public function expiresAt(string $url, int $timeoutSeconds): CarbonImmutable
    {
        $host = $this->publicHost->normalize((string) parse_url($url, PHP_URL_HOST));
        $port = parse_url($url, PHP_URL_PORT) ?? 443;

        // Connect to the addresses that were just checked, as OnlyPublicHosts does.
        foreach ($this->publicHost->addresses($host) as $address) {
            $certificate = $this->fetch($address, $port, $host, $timeoutSeconds);

            if ($certificate !== null) {
                $validTo = openssl_x509_parse($certificate)['validTo_time_t'] ?? null;

                if ($validTo === null) {
                    throw new CertificateException('The certificate could not be read.');
                }

                return CarbonImmutable::createFromTimestampUTC($validTo);
            }
        }

        throw new CertificateException("Could not connect to {$host}:{$port}.");
    }

    /**
     * Get the server's certificate, or null when the connection fails.
     */
    private function fetch(string $address, int $port, string $host, int $timeoutSeconds): mixed
    {
        $context = stream_context_create(['ssl' => [
            'capture_peer_cert' => true,
            // Sends the name for SNI, so servers with many sites pick the right certificate.
            'peer_name' => $host,
            'verify_peer' => false,
            'verify_peer_name' => false,
        ]]);
        $target = str_contains($address, ':') ? "[{$address}]" : $address;

        $client = @stream_socket_client("ssl://{$target}:{$port}", $errorCode, $errorMessage, $timeoutSeconds, STREAM_CLIENT_CONNECT, $context);

        if ($client === false) {
            return null;
        }

        $certificate = stream_context_get_params($client)['options']['ssl']['peer_certificate'] ?? null;
        fclose($client);

        return $certificate;
    }
}
