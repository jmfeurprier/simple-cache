# Simple cache package

Allows caching of data (with Memcached, file-system, etc).

## Installation & Requirements

Install with [Composer](https://getcomposer.org):

```shell script
composer require jmf/simple-cache
```

## Usage

### Initialization

#### Memcached Storage

```php
<?php

use Jmf\Cache\Cache;
use Jmf\Cache\Storage\MemcachedStorage;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/* @var ClockInterface $clock */
/* @var LoggerInterface $logger */

$storage = MemcachedStorage::createFromCredentials('123.45.67.89');
$cache   = new Cache($storage, $clock, $logger);
```

#### File System Storage

```php
<?php

use Jmf\Cache\Cache;
use Jmf\Cache\Storage\FileSystemStorage;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/* @var ClockInterface $clock */
/* @var LoggerInterface $logger */

$storage = new FileSystemStorage('/tmp/cache');
$cache   = new Cache($storage, $clock, $logger);
```

#### Volatile (per-process) Storage

```php
<?php

use Jmf\Cache\Cache;
use Jmf\Cache\Storage\VolatileStorage;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/* @var ClockInterface $clock */
/* @var LoggerInterface $logger */

$storage = new VolatileStorage();
$cache   = new Cache($storage, $clock, $logger);
```

#### Null Storage (caches nothing)

```php
<?php

use Jmf\Cache\Cache;
use Jmf\Cache\Storage\NullStorage;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/* @var ClockInterface $clock */
/* @var LoggerInterface $logger */

$storage = new NullStorage();
$cache   = new Cache($storage, $clock, $logger);
```

### Storing data into cache

```php
<?php

$objectToStore = new \stdClass();
$objectToStore->bar = 'baz';

$cache->set('foo', $objectToStore);
```

### Retrieving data from cache

```php
<?php

$object = $cache->get('foo');

// ...

$object = $cache->delete('foo');
```

### Testing data presence in cache

```php
<?php

if ($cache->has('foo') {
    // ...
}
```

### Removing data from cache

```php
<?php

$cache->delete('foo');
```
