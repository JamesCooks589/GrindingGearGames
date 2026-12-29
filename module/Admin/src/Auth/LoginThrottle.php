<?php

declare(strict_types=1);

namespace Admin\Auth;

interface LoginThrottle
{
    /** Counts a login attempt from this address, and says whether it may go ahead. */
    public function allow(string $address): bool;

    public function reset(string $address): void;
}
