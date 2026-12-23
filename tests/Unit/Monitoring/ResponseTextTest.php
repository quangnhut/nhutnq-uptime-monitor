<?php

namespace Tests\Unit\Monitoring;

use App\Monitoring\ResponseText;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Http\Client\Response;
use Tests\TestCase;

class ResponseTextTest extends TestCase
{
    private const LIMIT = 1024 * 1024;

    public function test_a_plain_body_is_returned_as_it_is(): void
    {
        $this->assertSame('Welcome', $this->text('Welcome'));
        $this->assertSame('Welcome', $this->text('Welcome', 'identity'));
    }

    public function test_a_plain_body_is_cut_off_at_the_limit(): void
    {
        $this->assertSame(self::LIMIT, strlen($this->text(str_repeat('a', self::LIMIT + 10))));
    }

    public function test_gzip_and_deflate_bodies_are_decompressed(): void
    {
        $this->assertSame('Welcome', $this->text(gzencode('Welcome'), 'gzip'));
        $this->assertSame('Welcome', $this->text(gzencode('Welcome'), 'X-GZIP'));
        $this->assertSame('Welcome', $this->text(gzcompress('Welcome'), 'deflate'));
    }

    public function test_a_compression_bomb_expands_only_to_the_limit(): void
    {
        // Expands to 64 MB, far above the limit. Built in pieces to keep the test small.
        $deflate = deflate_init(ZLIB_ENCODING_GZIP, ['level' => 9]);
        $bomb = '';
        $zeros = str_repeat("\0", self::LIMIT);
        foreach (range(1, 64) as $ignored) {
            $bomb .= deflate_add($deflate, $zeros, ZLIB_NO_FLUSH);
        }
        $bomb .= deflate_add($deflate, '', ZLIB_FINISH);

        memory_reset_peak_usage();
        $memoryBefore = memory_get_usage();
        $text = $this->text($bomb, 'gzip');

        $this->assertSame(self::LIMIT, strlen($text));
        $this->assertLessThan(8 * self::LIMIT, memory_get_peak_usage() - $memoryBefore);
    }

    public function test_a_cut_off_compressed_body_keeps_what_could_be_read(): void
    {
        $compressed = gzencode('Welcome'.random_bytes(50_000));

        $this->assertStringStartsWith('Welcome', $this->text(substr($compressed, 0, 1000), 'gzip'));
    }

    public function test_other_compression_cannot_be_read(): void
    {
        $this->assertNull($this->text('...', 'br'));
        $this->assertNull($this->text(gzencode('Welcome'), 'gzip, br'));
    }

    private function text(string $body, ?string $encoding = null): ?string
    {
        $headers = $encoding === null ? [] : ['Content-Encoding' => $encoding];

        return (new ResponseText(self::LIMIT))->of(new Response(new Psr7Response(200, $headers, $body)));
    }
}
