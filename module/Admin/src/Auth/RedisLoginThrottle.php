<?php

declare(strict_types=1);

namespace Admin\Auth;

use Redis;

/** Allows ten attempts per address every fifteen minutes. */
final class RedisLoginThrottle implements LoginThrottle
{
    private const MAX_ATTEMPTS = 10;
    private const WINDOW       = 900;

    private ?Redis $redis = null;

    public function __construct(private readonly string $host)
    {
    }

    public function allow(string $address): bool
    {
        $key = self::key($address);

        // Creating the key with its expiry in one step means it can never get stuck without one.
        $this->redis()->set($key, 0, ['nx', 'ex' => self::WINDOW]);

        return $this->redis()->incr($key) <= self::MAX_ATTEMPTS;
    }

    public function reset(string $address): void
    {
        $this->redis()->del(self::key($address));
    }

    private static function key(string $address): string
    {
        return "login-attempts:$address";
    }

    private function redis(): Redis
    {
        if ($this->redis === null) {
            $this->redis = new Redis();
            $this->redis->connect($this->host, 6379, 2.0);
        }

        return $this->redis;
    }
}
