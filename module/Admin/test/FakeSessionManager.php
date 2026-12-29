<?php

declare(strict_types=1);

namespace AdminTest;

use Laminas\Session\SessionManager;
use Laminas\Session\Storage\ArrayStorage;

/** Keeps the session in memory, because PHP can't start a real one once PHPUnit has printed something. */
final class FakeSessionManager extends SessionManager
{
    public int $regenerated = 0;

    public function __construct()
    {
        parent::__construct(null, new ArrayStorage());
    }

    public function start($preserveStorage = false)
    {
    }

    public function writeClose()
    {
    }

    public function regenerateId($deleteOldSession = true)
    {
        $this->regenerated++;

        return $this;
    }

    public function destroy(?array $options = null)
    {
        $this->getStorage()->clear();
    }
}
