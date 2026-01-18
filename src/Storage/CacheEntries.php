<?php

declare(strict_types=1);

namespace Jmf\SimpleCache\Storage;

use Webmozart\Assert\Assert;

readonly class CacheEntries
{
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(
        private array $values,
        private int $creationTimestamp,
        private ?int $expirationTimestamp,
    ) {
        Assert::isMap($values);
    }

    /**
     * @return array<string, mixed>
     */
    public function getValues(): array
    {
        return $this->values;
    }

    public function getCreationTimestamp(): int
    {
        return $this->creationTimestamp;
    }

    public function getExpirationTimestamp(): ?int
    {
        return $this->expirationTimestamp;
    }
}
