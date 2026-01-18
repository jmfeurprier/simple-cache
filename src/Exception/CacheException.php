<?php

declare(strict_types=1);

namespace Jmf\SimpleCache\Exception;

use Exception;
use Psr\SimpleCache\CacheException as PsrCacheException;
use Throwable;

class CacheException extends Exception implements PsrCacheException
{
    public function __construct(
        string $message,
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            message:  $message,
            previous: $previous,
        );
    }
}
