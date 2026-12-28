<?php

declare(strict_types=1);

// Used by vendor/bin/laminas to find our console commands.
use Laminas\Mvc\Application;

return Application::init(require __DIR__ . '/application.config.php')->getServiceManager();
