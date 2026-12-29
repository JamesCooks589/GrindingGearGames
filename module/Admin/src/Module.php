<?php

declare(strict_types=1);

namespace Admin;

use Admin\Auth\Guard;
use Laminas\Mvc\MvcEvent;

final class Module
{
    /** @return array<string, mixed> */
    public function getConfig(): array
    {
        return require __DIR__ . '/../config/module.config.php';
    }

    public function onBootstrap(MvcEvent $event): void
    {
        // A negative priority runs this after the router has matched a route.
        $event->getApplication()->getEventManager()->attach(MvcEvent::EVENT_ROUTE, new Guard(), -100);
    }
}
