<?php

declare(strict_types=1);

use Doctrine\DBAL\Driver\PDO\SQLite\Driver;

// Loaded after the app's own config, so tests run on an in-memory database.
return [
    'doctrine' => ['connection' => ['orm_default' => [
        'driverClass' => Driver::class,
        'params'      => ['memory' => true],
    ]]],
];
