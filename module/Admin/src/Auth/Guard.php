<?php

declare(strict_types=1);

namespace Admin\Auth;

use Laminas\Http\Response;
use Laminas\Mvc\MvcEvent;

use function str_starts_with;

/**
 * Stands in front of every admin route. New routes are protected without having to
 * remember anything, because only the login page is let through.
 */
final class Guard
{
    public function __invoke(MvcEvent $event): ?Response
    {
        $route = (string) $event->getRouteMatch()?->getMatchedRouteName();

        if ($route !== 'admin' && ! str_starts_with($route, 'admin/')) {
            return null;
        }

        $admin = $event->getApplication()->getServiceManager()->get(AdminAuth::class)->currentAdmin();
        $event->getViewModel()->setTemplate('layout/admin')->setVariable('admin', $admin);

        if ($admin !== null || $route === 'admin/login') {
            return null;
        }

        $response = $event->getResponse();
        $response->setStatusCode(302);
        $response->getHeaders()->addHeaderLine(
            'Location',
            $event->getRouter()->assemble([], ['name' => 'admin/login']),
        );

        return $response;
    }
}
