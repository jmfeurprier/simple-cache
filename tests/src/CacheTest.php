<?php

declare(strict_types=1);

namespace Jmf\SimpleCache;

use DateTimeImmutable;
use Jmf\SimpleCache\Storage\CacheEntry;
use Jmf\SimpleCache\Storage\StorageInterface;
use Override;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

final class CacheTest extends TestCase
{
    private StorageInterface & MockObject $storage;

    private ClockInterface & MockObject $clock;

    private Cache $cache;

    #[Override]
    protected function setUp(): void
    {
        $this->storage = $this->createMock(StorageInterface::class);
        $this->clock   = $this->createMock(ClockInterface::class);
        $logger        = $this->createStub(LoggerInterface::class);

        $this->cache = new Cache(
            $this->storage,
            $this->clock,
            $logger,
        );
    }

    public function testStoreAndFetch(): void
    {
        $key     = 'foo';
        $content = 'bar';
        $now     = $this->createStub(DateTimeImmutable::class);

        $cacheEntry = new CacheEntry($key, $content, $now->getTimestamp(), null);

        $this->storage->expects($this->once())->method('set');
        $this->storage->expects($this->once())->method('get')->with($key)->willReturn($cacheEntry);

        $this->clock->expects($this->atLeastOnce())->method('now')->willReturn($now);

        $this->cache->set($key, $content);

        $result = $this->cache->get($key);

        self::assertSame($content, $result);
    }
}
