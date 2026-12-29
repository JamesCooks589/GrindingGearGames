<?php

declare(strict_types=1);

namespace ApplicationTest;

use Application\Controller\IndexController;

final class HomePageTest extends AppTestCase
{
    public function testListsOpenRolesInOrder(): void
    {
        $this->save(self::job('second', 'Second role', 2), self::job('first', 'First role', 1));

        $this->dispatch('/');

        $this->assertResponseStatusCode(200);
        $this->assertControllerName(IndexController::class);
        $this->assertQueryCount('.role', 2);
        $this->assertQueryContentContains('.role:first-child .role__title', 'First role');
    }

    public function testLinksEachRoleToItsPage(): void
    {
        $this->save(self::job('first', 'First role', 1), self::job('second', 'Second role', 2));

        $this->dispatch('/');

        $this->assertQuery('#first a[href="/careers/first"]');
        $this->assertQuery('#second a[href="/careers/second"]');
    }

    public function testHidesClosedRoles(): void
    {
        $closed = self::job('closed', 'Closed role');
        $closed->close();
        $this->save($closed);

        $this->dispatch('/');

        $this->assertNotQuery('.role');
        $this->assertQuery('.roles__empty');
    }

    public function testEscapesRoleText(): void
    {
        $this->save(self::job('xss', '<script>alert(1)</script>'));

        $this->dispatch('/');

        self::assertStringNotContainsString('<script>alert(1)', $this->getResponse()->getContent());
    }

    public function testIsLabelledAsUnofficialAndNotIndexed(): void
    {
        $this->dispatch('/');

        $this->assertQuery('meta[name="robots"][content="noindex, nofollow"]');
        $this->assertQueryContentRegex('.notice', '/Unofficial concept/');
    }

    public function testUnknownPageIsNotFound(): void
    {
        $this->dispatch('/nope');

        $this->assertResponseStatusCode(404);
    }
}
