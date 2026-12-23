<?php

namespace App\Monitoring;

use Illuminate\Http\Client\Response;

/**
 * Reads a response body as text, for searching it.
 *
 * Checks keep compressed bodies compressed (see LimitResponseSize), so this
 * decompresses them, but never to more than the limit.
 */
class ResponseText
{
    public function __construct(private int $maxBytes = 1024 * 1024) {}

    /**
     * Get the start of the body, or null when its compression cannot be read.
     */
    public function of(Response $response): ?string
    {
        $body = $response->body();

        return match (strtolower(trim($response->header('Content-Encoding')))) {
            '', 'identity' => substr($body, 0, $this->maxBytes),
            'gzip', 'x-gzip' => $this->inflate($body, ZLIB_ENCODING_GZIP),
            // Servers send zlib data as "deflate".
            'deflate' => $this->inflate($body, ZLIB_ENCODING_DEFLATE),
            default => null,
        };
    }

    private function inflate(string $compressed, int $encoding): string
    {
        $context = inflate_init($encoding);
        $text = '';

        // One compressed kilobyte expands to at most about a megabyte, so small
        // pieces keep memory use low even for a compression bomb.
        foreach (str_split($compressed, 1024) as $piece) {
            $output = @inflate_add($context, $piece, ZLIB_SYNC_FLUSH);

            // A broken or cut-off body: keep what could be read.
            if ($output === false) {
                break;
            }

            $text .= $output;

            if (strlen($text) >= $this->maxBytes) {
                break;
            }
        }

        return substr($text, 0, $this->maxBytes);
    }
}
