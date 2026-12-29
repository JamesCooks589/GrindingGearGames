<?php

declare(strict_types=1);

namespace Admin\Auth;

use Admin\Entity\AdminUser;
use Doctrine\ORM\EntityManagerInterface;
use Laminas\Session\Container;
use Laminas\Session\ManagerInterface;

use function password_hash;

use const PASSWORD_DEFAULT;

/** Logs admins in and out, and knows who is logged in. The session only stores their id. */
final class AdminAuth
{
    private const SESSION_NAME = 'admin_auth';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ManagerInterface $session,
        private readonly LoginThrottle $throttle,
    ) {
    }

    public function logIn(string $email, #[\SensitiveParameter] string $password, string $address): LoginResult
    {
        if (! $this->throttle->allow($address)) {
            return LoginResult::TooManyAttempts;
        }

        $admin = $this->entityManager->getRepository(AdminUser::class)
            ->findOneBy(['email' => AdminUser::normaliseEmail($email)]);

        if ($admin === null) {
            // Do the same slow work as a real check, so timing doesn't reveal which emails exist.
            password_hash($password, PASSWORD_DEFAULT);
            return LoginResult::WrongDetails;
        }

        if (! $admin->hasPassword($password)) {
            return LoginResult::WrongDetails;
        }

        if ($admin->needsRehash()) {
            $admin->setPassword($password);
            $this->entityManager->flush();
        }

        $this->throttle->reset($address);
        // A new session id means one planted before login is worthless.
        $this->session->regenerateId();
        $this->container()->adminId = $admin->getId();

        return LoginResult::Success;
    }

    public function currentAdmin(): ?AdminUser
    {
        $id = $this->container()->adminId;

        // Looked up every time, so deleting an admin logs them out straight away.
        return $id === null ? null : $this->entityManager->find(AdminUser::class, $id);
    }

    public function logOut(): void
    {
        $this->session->destroy();
    }

    private function container(): Container
    {
        return new Container(self::SESSION_NAME, $this->session);
    }
}
