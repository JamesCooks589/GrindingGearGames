<?php

declare(strict_types=1);

namespace Application;

final class Module
{
    /** @return array<string, mixed> */
    public function getConfig(): array
    {
        return require __DIR__ . '/../config/module.config.php';
    }
}
