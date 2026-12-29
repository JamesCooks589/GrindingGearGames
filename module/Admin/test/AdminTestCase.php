<?php

declare(strict_types=1);

namespace AdminTest;

use Admin\Auth\LoginThrottle;
use Admin\Entity\AdminUser;
use Admin\Form\CsrfForm;
use Application\Entity\Job;
use ApplicationTest\AppTestCase;
use Laminas\Session\Container;
use Laminas\Session\ManagerInterface;

abstract class AdminTestCase extends AppTestCase
{
    protected const EMAIL    = 'admin@example.com';
    protected const PASSWORD = 'correct horse battery';

    protected FakeSessionManager $session;
    protected FakeLoginThrottle $throttle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->session  = new FakeSessionManager();
        $this->throttle = new FakeLoginThrottle();
        Container::setDefaultManager($this->session);

        $services = $this->getApplicationServiceLocator();
        $services->setAllowOverride(true);
        $services->setService(ManagerInterface::class, $this->session);
        $services->setService(LoginThrottle::class, $this->throttle);
    }

    protected function logIn(): AdminUser
    {
        $admin = new AdminUser(self::EMAIL, self::PASSWORD);
        $this->save($admin);
        $container          = new Container('admin_auth', $this->session);
        $container->adminId = $admin->getId();

        return $admin;
    }

    /** @param array<string, string> $data */
    protected function post(string $path, array $data = []): void
    {
        $this->dispatch($path, 'POST', $data + ['csrf' => (new CsrfForm())->get('csrf')->getValue()]);
    }

    protected function findJob(string $slug): ?Job
    {
        $this->entityManager->clear();

        return $this->entityManager->getRepository(Job::class)->findOneBySlug($slug);
    }
}
