<?php

declare(strict_types=1);

namespace Jmf\SimpleCache\Storage;

use Jmf\SimpleCache\Exception\CacheException;
use Override;

class FileSystemStorage implements StorageInterface
{
    private const string CACHE_FILE_SUFFIX = '.cache';

    public function __construct(
        private string $basePath,
    ) {
        $this->basePath = rtrim($this->basePath, '/\\') . '/';
    }

    #[Override]
    public function set(CacheEntry $cacheEntry): void
    {
        $this->doSet($cacheEntry);
    }

    #[Override]
    public function setMultiple(CacheEntries $cacheEntries): void
    {
        foreach ($cacheEntries->getValues() as $key => $content) {
            $this->doSet(
                new CacheEntry(
                    $key,
                    $content,
                    $cacheEntries->getCreationTimestamp(),
                    $cacheEntries->getExpirationTimestamp(),
                ),
            );
        }
    }

    /**
     * @throws CacheException
     */
    private function doSet(CacheEntry $cacheEntry): void
    {
        $cacheFilePath = $this->getCacheFilePath($cacheEntry->getKey());
        $packedEntry   = serialize($cacheEntry);

        if (false === file_put_contents($cacheFilePath, $packedEntry)) {
            throw new CacheException(
                sprintf(
                    'Failed storing cache entry to %s',
                    $cacheFilePath,
                ),
            );
        }
    }

    #[Override]
    public function get(string $key): ?CacheEntry
    {
        return $this->doGet($key);
    }

    #[Override]
    public function getMultiple(iterable $keys): iterable
    {
        $entries = [];

        foreach ($keys as $key) {
            $entry = $this->doGet($key);

            if ($entry instanceof CacheEntry) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    /**
     * @throws CacheException
     */
    private function doGet(string $key): ?CacheEntry
    {
        $cacheFilePath = $this->getCacheFilePath($key);

        // Cache file missing?
        if (!file_exists($cacheFilePath)) {
            return null;
        }

        $fileContent = file_get_contents($cacheFilePath);

        // File read failure?
        if (false === $fileContent) {
            throw new CacheException(
                sprintf(
                    'Failed reading cache file %s',
                    $cacheFilePath,
                ),
            );
        }

        $cacheEntry = unserialize($fileContent);

        if ($cacheEntry instanceof CacheEntry) {
            return $cacheEntry;
        }

        throw new CacheException(
            sprintf(
                'Failed reading cache file %s',
                $cacheFilePath,
            ),
        );
    }

    #[Override]
    public function has(string $key): bool
    {
        $cacheFilePath = $this->getCacheFilePath($key);

        return file_exists($cacheFilePath);
    }

    #[Override]
    public function delete(string $key): void
    {
        $this->doDelete($key);
    }

    #[Override]
    public function deleteMultiple(iterable $keys): void
    {
        foreach ($keys as $key) {
            $this->doDelete($key);
        }
    }

    /**
     * @throws CacheException
     */
    private function doDelete(string $key): void
    {
        $cacheFilePath = $this->getCacheFilePath($key);

        if (!unlink($cacheFilePath)) {
            throw new CacheException(
                sprintf(
                    'Failed deleting cache file %s',
                    $cacheFilePath,
                ),
            );
        }
    }

    #[Override]
    public function clear(): void
    {
        $mask           = '*' . self::CACHE_FILE_SUFFIX;
        $cacheFilePaths = glob($this->basePath . $mask);

        if (!is_iterable($cacheFilePaths)) {
            throw new CacheException('Failed deleting cache files.');
        }

        foreach ($cacheFilePaths as $cacheFilePath) {
            if (!unlink($cacheFilePath)) {
                throw new CacheException(
                    sprintf(
                        'Failed deleting cache file at %s',
                        $cacheFilePath,
                    ),
                );
            }
        }
    }

    private function getCacheFilePath(string $key): string
    {
        return $this->basePath . md5($key) . self::CACHE_FILE_SUFFIX;
    }
}
