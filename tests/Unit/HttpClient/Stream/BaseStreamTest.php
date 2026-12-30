<?php

declare(strict_types=1);

namespace MaxMessenger\Uploader\Tests\Unit\HttpClient\Stream;

use Codeception\Test\Unit;
use LogicException;
use MaxMessenger\Uploader\Exception\StreamException;
use MaxMessenger\Uploader\HttpClient\Stream\BaseStream;
use MaxMessenger\Uploader\HttpClient\Stream\ResourceStream;

use function fclose;
use function fopen;
use function str_repeat;

final class BaseStreamTest extends Unit
{
    public function testReadRejectsMoreBytesThanRequested(): void
    {
        $stream = new class (1) extends BaseStream {
            public function isSeekable(): bool
            {
                return false;
            }

            protected function readBytes(int $length): string
            {
                return str_repeat('x', $length + 1);
            }

            protected function seekTo(int $position): void
            {
                throw new LogicException("Cannot seek to byte $position in this stream.");
            }
        };

        $this->expectException(StreamException::class);
        $this->expectExceptionMessage('Read more data than requested.');
        $stream->read(1);
    }

    public function testReadRejectsPrematureEndOfResource(): void
    {
        $resource = fopen('php://memory', 'w+b');
        self::assertNotFalse($resource);
        $stream = new ResourceStream($resource, true, 0, 1);

        try {
            $this->expectException(StreamException::class);
            $this->expectExceptionMessage('Not enough data to read.');
            $stream->read(1);
        } finally {
            fclose($resource);
        }
    }

    public function testSeekingToCurrentPositionDoesNotRepositionNonSeekableResource(): void
    {
        $resource = fopen('php://memory', 'w+b');
        self::assertNotFalse($resource);

        try {
            $stream = new ResourceStream($resource, false, 0, 1);
            $stream->seek(0);

            self::assertSame(0, $stream->tell());
        } finally {
            fclose($resource);
        }
    }
}
