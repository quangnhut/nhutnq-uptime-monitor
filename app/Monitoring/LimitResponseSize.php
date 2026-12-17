<?php

namespace App\Monitoring;

use Closure;
use GuzzleHttp\Exception\ResponseException;
use GuzzleHttp\Promise\Create;
use Psr\Http\Message\RequestInterface;
use Throwable;

/**
 * HTTP client middleware that stops a download soon after it passes a limit.
 * cURL reports progress between batches of reads, so it can overshoot a little.
 *
 * A large page is not an error: the website answered, so the response is kept
 * with its status code and a body that is cut off.
 */
class LimitResponseSize
{
    public function __construct(private int $maxBytes = 1024 * 1024) {}

    public function __invoke(callable $handler): Closure
    {
        return function (RequestInterface $request, array $options) use ($handler) {
            $options['progress'] = function (int|float $total, int|float $downloaded) {
                if ($downloaded > $this->maxBytes) {
                    throw new ResponseTooLargeException;
                }
            };

            // Keep compressed bodies compressed. Otherwise a small download could
            // expand to gigabytes without reaching the limit.
            $options['decode_content'] = false;

            return $handler($request, $options)->then(null, function (Throwable $exception) {
                if ($exception instanceof ResponseException
                    && $exception->getPrevious() instanceof ResponseTooLargeException) {
                    return $exception->getResponse();
                }

                return Create::rejectionFor($exception);
            });
        };
    }
}
