<?php

declare(strict_types=1);

namespace Jmf\SimpleCache;

use DateInterval;
use DateTime;
use DateTimeInterface;
use Jmf\SimpleCache\Exception\InvalidArgumentException;
use Jmf\SimpleCache\Storage\CacheEntries;
use Jmf\SimpleCache\Storage\CacheEntry;
use Jmf\SimpleCache\Storage\StorageInterface;
use Override;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use Throwable;

/**
 * Allows to store any kind of content (text, html, object, etc) into cache.
 */
readonly class Cache implements CacheInterface
{
    public function __construct(
        private StorageInterface $storage,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    #[Override]
    public function get(
        string $key,
        mixed $default = null,
    ): mixed {
        $cacheEntry = null;

        try {
            $cacheEntry = $this->storage->get($key);
        } catch (Throwable $e) {
            $this->log(
                message:   sprintf("Failed retrieving cache content for key '%s'.", $key),
                exception: $e,
            );
        }

        if (!$cacheEntry instanceof CacheEntry) {
            return $default;
        }

        if ($this->isExpired($cacheEntry)) {
            return $default;
        }

        return $cacheEntry->getContent();
    }

    private function isExpired(CacheEntry $cacheEntry): bool
    {
        if (null === $cacheEntry->getExpirationTimestamp()) {
            return false;
        }

        $nowTimestamp = $this->clock->now()->getTimestamp();

        return ($nowTimestamp > $cacheEntry->getExpirationTimestamp());
    }

    #[Override]
    public function set(
        string $key,
        mixed $value,
        DateInterval | int | null $ttl = null,
    ): bool {
        $creationDateTime = $this->clock->now();

        $cacheEntry = new CacheEntry(
            $key,
            $value,
            $creationDateTime->getTimestamp(),
            $this->getExpirationTimestamp($creationDateTime, $ttl),
        );

        try {
            $this->storage->set($cacheEntry);
        } catch (Throwable $e) {
            $this->log(
                message:   sprintf("Failed setting cache content for key '%s'.", $key),
                exception: $e,
            );

            return false;
        }

        return true;
    }

    #[Override]
    public function delete(string $key): bool
    {
        try {
            $this->storage->delete($key);
        } catch (Throwable $e) {
            $this->log(
                message:   sprintf("Failed deleting cache entry '%s'.", $key),
                exception: $e,
            );

            return false;
        }

        return true;
    }

    #[Override]
    public function clear(): bool
    {
        try {
            $this->storage->clear();
        } catch (Throwable $e) {
            $this->log(
                message:   'Failed clearing cache.',
                exception: $e,
            );

            return false;
        }

        return true;
    }

    #[Override]
    public function getMultiple(
        iterable $keys,
        mixed $default = null,
    ): iterable {
        $cacheEntries = [];

        try {
            $cacheEntries = $this->storage->getMultiple($keys);
        } catch (Throwable $e) {
            $this->log(
                message:   'Failed retrieving cache content.',
                exception: $e,
            );
        }

        $indexed = [];
        foreach ($cacheEntries as $cacheEntry) {
            $indexed[$cacheEntry->getKey()] = $cacheEntry;
        }

        $results = [];
        foreach ($keys as $key) {
            $results[$key] = $indexed[$key] ?? $default;
        }

        return $results;
    }

    /**
     * @param iterable<string, mixed> $values
     */
    #[Override]
    public function setMultiple(
        iterable $values,
        DateInterval | int | null $ttl = null,
    ): bool {
        $creationDateTime = $this->clock->now();

        try {
            $this->storage->setMultiple(
                new CacheEntries(
                    iterator_to_array($values),
                    $creationDateTime->getTimestamp(),
                    $this->getExpirationTimestamp($creationDateTime, $ttl),
                ),
            );
        } catch (Throwable $e) {
            $this->log(
                message:   'Failed adding content to cache.',
                exception: $e,
            );

            return false;
        }

        return true;
    }

    #[Override]
    public function deleteMultiple(iterable $keys): bool
    {
        try {
            $this->storage->deleteMultiple($keys);
        } catch (Throwable $e) {
            $this->log(
                message:   'Failed deleting cache content.',
                exception: $e,
            );

            return false;
        }

        return true;
    }

    #[Override]
    public function has(string $key): bool
    {
        try {
            return $this->storage->has($key);
        } catch (Throwable $e) {
            $this->log(
                message:   sprintf("Failed querying cache entry existence for key '%s'.", $key),
                exception: $e,
            );
        }

        return false;
    }

    /**
     * @throws InvalidArgumentException
     */
    private function getExpirationTimestamp(
        DateTimeInterface $creationDateTime,
        DateInterval | int | null $ttl = null,
    ): ?int {
        if (null === $ttl) {
            return null;
        }

        if ($ttl instanceof DateInterval) {
            if (0 !== $ttl->invert) {
                throw new InvalidArgumentException('Invalid cache expiration interval.');
            }

            return DateTime::createFromInterface($creationDateTime)->add($ttl)->getTimestamp();
        }

        if ($ttl < 1) {
            throw new InvalidArgumentException('Invalid cache TTL.');
        }

        return $creationDateTime->getTimestamp() + $ttl;
    }

    private function log(
        string $message,
        ?Throwable $exception = null,
    ): void {
        $this->logger->critical(
            $message,
            [
                'exception' => $exception,
            ],
        );
    }
}
