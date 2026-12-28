<?php

declare(strict_types=1);

use Doctrine\DBAL\Driver\PDO\MySQL\Driver;

return [
    'doctrine' => [
        'connection' => [
            'orm_default' => [
                'driverClass' => Driver::class,
                'params'      => [
                    'host'     => getenv('DB_HOST') ?: '127.0.0.1',
                    'port'     => getenv('DB_PORT') ?: '3306',
                    'dbname'   => getenv('DB_NAME') ?: 'studio',
                    'user'     => getenv('DB_USER') ?: 'studio',
                    'password' => getenv('DB_PASSWORD') ?: 'studio',
                    'charset'  => 'utf8mb4',
                ],
            ],
        ],
        'migrations_configuration' => [
            'orm_default' => [
                'migrations_paths' => ['Application\Migrations' => 'data/migrations'],
                'table_storage'    => ['table_name' => 'migration_versions'],
            ],
        ],
    ],
];
