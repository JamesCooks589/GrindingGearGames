<?php

declare(strict_types=1);

use Laminas\Mvc\Application;

chdir(dirname(__DIR__));

// Let PHP's built-in server hand over real files itself.
if (PHP_SAPI === 'cli-server') {
    $path = realpath(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if ($path && $path !== __FILE__ && str_starts_with($path, __DIR__) && is_file($path)) {
        return false;
    }
}

require 'vendor/autoload.php';

Application::init(require 'config/application.config.php')->run();
