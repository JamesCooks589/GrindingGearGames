<?php

declare(strict_types=1);

namespace AdminTest;

use Admin\Entity\AdminUser;
use Laminas\Session\Container;
use PHPUnit\Framework\Attributes\DataProvider;

final class AuthTest extends AdminTestCase
{
    #[DataProvider('protectedPages')]
    public function testSendsVisitorsToTheLoginPage(string $path, string $method): void
    {
        $this->save(self::job('web', 'Web Programmer'));

        $this->dispatch($path, $method);

        $this->assertRedirectTo('/admin/login');
        self::assertNotNull($this->findJob('web'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function protectedPages(): iterable
    {
        yield 'list' => ['/admin', 'GET'];
        yield 'add' => ['/admin/roles/new', 'POST'];
        yield 'edit' => ['/admin/roles/1', 'POST'];
        yield 'move' => ['/admin/roles/1/move', 'POST'];
        yield 'delete' => ['/admin/roles/1/delete', 'POST'];
        yield 'log out' => ['/admin/logout', 'POST'];
    }

    public function testLogsInWithTheRightPassword(): void
    {
        $this->save(new AdminUser(self::EMAIL, self::PASSWORD));

        $this->post('/admin/login', ['email' => ' Admin@Example.com ', 'password' => self::PASSWORD]);

        $this->assertRedirectTo('/admin');
        self::assertSame(1, (new Container('admin_auth', $this->session))->adminId);
        self::assertSame(1, $this->session->regenerated);
        self::assertSame(1, $this->throttle->resets);
    }

    #[DataProvider('wrongDetails')]
    public function testRejectsWrongDetailsWithOneMessage(string $email, string $password): void
    {
        $this->save(new AdminUser(self::EMAIL, self::PASSWORD));

        $this->post('/admin/login', ['email' => $email, 'password' => $password]);

        $this->assertResponseStatusCode(422);
        $this->assertQueryContentContains('.message--error', 'That email and password don’t match an admin account.');
        self::assertNull((new Container('admin_auth', $this->session))->adminId);
        self::assertStringNotContainsString($password, $this->getResponse()->getContent());
    }

    /** @return iterable<string, array{string, string}> */
    public static function wrongDetails(): iterable
    {
        yield 'wrong password' => [self::EMAIL, 'not the password'];
        yield 'unknown email' => ['nobody@example.com', self::PASSWORD];
    }

    public function testBlocksTooManyAttemptsEvenWithTheRightPassword(): void
    {
        $this->save(new AdminUser(self::EMAIL, self::PASSWORD));
        $this->throttle->blocked = true;

        $this->post('/admin/login', ['email' => self::EMAIL, 'password' => self::PASSWORD]);

        $this->assertResponseStatusCode(429);
        self::assertNull((new Container('admin_auth', $this->session))->adminId);
    }

    public function testRejectsALoginFromAnotherSite(): void
    {
        $this->save(new AdminUser(self::EMAIL, self::PASSWORD));

        $this->post('/admin/login', ['email' => self::EMAIL, 'password' => self::PASSWORD, 'csrf' => 'forged']);

        $this->assertResponseStatusCode(422);
        $this->assertQueryContentContains('.message--error', 'This form expired. Check your changes and send it again.');
    }

    public function testLogsOut(): void
    {
        $this->logIn();

        $this->post('/admin/logout');

        $this->assertRedirectTo('/admin');
        self::assertNull((new Container('admin_auth', $this->session))->adminId);
    }

    public function testDeletedAdminsLoseAccess(): void
    {
        $this->logIn();
        $this->entityManager->createQuery('DELETE FROM ' . AdminUser::class)->execute();

        $this->dispatch('/admin');

        $this->assertRedirectTo('/admin/login');
    }
}
