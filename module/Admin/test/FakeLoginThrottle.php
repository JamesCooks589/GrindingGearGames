<?php

declare(strict_types=1);

namespace AdminTest;

use Admin\Auth\LoginThrottle;

final class FakeLoginThrottle implements LoginThrottle
{
    public bool $blocked = false;
    public int $resets   = 0;

    public function allow(string $address): bool
    {
        return ! $this->blocked;
    }

    public function reset(string $address): void
    {
        $this->resets++;
    }
}
