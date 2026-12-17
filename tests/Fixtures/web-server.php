<?php

// Router script for a real local web server, started by LimitResponseSizeTest.

$sendMegabytes = function (int $megabytes): void {
    for ($sent = 0; $sent < $megabytes * 16 && ! connection_aborted(); $sent++) {
        echo str_repeat('a', 65536);
        flush();
    }
};

match ($_SERVER['REQUEST_URI']) {
    '/large' => $sendMegabytes(200),
    '/large-error' => [http_response_code(503), $sendMegabytes(200)],
    '/large-redirect' => [header('Location: /small', response_code: 302), $sendMegabytes(5)],
    '/gzip' => [header('Content-Encoding: gzip'), print gzencode(str_repeat('a', 20 * 1024 * 1024))],
    '/broken' => [header('Content-Length: 100'), print 'short'],
    default => print 'small',
};
