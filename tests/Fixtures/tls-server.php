<?php

// A real local TLS server, started by CertificateReaderTest. Its self-signed
// certificate expires after the number of days given as the first argument.

$key = openssl_pkey_new(['private_key_bits' => 2048]);
$csr = openssl_csr_new(['commonName' => 'tls.test'], $key);
$certificate = openssl_csr_sign($csr, null, $key, (int) $argv[1]);
openssl_x509_export($certificate, $certificatePem);
openssl_pkey_export($key, $keyPem);

$pemFile = tempnam(sys_get_temp_dir(), 'tls');
file_put_contents($pemFile, $certificatePem.$keyPem);

$context = stream_context_create(['ssl' => ['local_cert' => $pemFile, 'verify_peer' => false]]);
$server = stream_socket_server('ssl://127.0.0.1:0', $errorCode, $errorMessage, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $context);

echo 'Listening on '.stream_socket_get_name($server, false).PHP_EOL;

while (true) {
    if ($client = @stream_socket_accept($server, -1)) {
        fclose($client);
    }
}
