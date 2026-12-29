<?php

declare(strict_types=1);

namespace ApplicationTest;

use Application\Controller\JobController;
use Application\Entity\Job;

final class JobPageTest extends AppTestCase
{
    public function testShowsAnOpenRole(): void
    {
        $this->save(new Job('web-programmer', 'Web Programmer', 'Web', 'A summary.', ['PHP', 'SASS'], ['Redis']));

        $this->dispatch('/careers/web-programmer');

        $this->assertResponseStatusCode(200);
        $this->assertControllerName(JobController::class);
        $this->assertQueryContentContains('title', 'Web Programmer · Grinding Gear Games');
        $this->assertQueryContentContains('.job__title', 'Web Programmer');
        $this->assertQueryContentContains('.job__summary', 'A summary.');
        $this->assertQueryCount('.job__needs li', 2);
        $this->assertQueryContentContains('.job__bonuses li', 'Redis');
    }

    public function testLeavesOutBonusesWhenThereAreNone(): void
    {
        $this->save(self::job('vfx-artist', 'VFX Artist'));

        $this->dispatch('/careers/vfx-artist');

        $this->assertResponseStatusCode(200);
        $this->assertNotQuery('.job__bonuses');
    }

    public function testMissingRoleIsNotFound(): void
    {
        $this->dispatch('/careers/nope');

        $this->assertResponseStatusCode(404);
    }

    public function testClosedRoleIsNotFound(): void
    {
        $job = self::job('closed', 'Closed role');
        $job->close();
        $this->save($job);

        $this->dispatch('/careers/closed');

        $this->assertResponseStatusCode(404);
    }

    public function testEscapesRoleText(): void
    {
        $this->save(self::job('xss', '<script>alert(1)</script>'));

        $this->dispatch('/careers/xss');

        $this->assertResponseStatusCode(200);
        self::assertStringNotContainsString('<script>alert(1)', $this->getResponse()->getContent());
    }

    public function testEscapesTheTabTitleOnlyOnce(): void
    {
        $this->save(self::job('art', 'Art & Design'));

        $this->dispatch('/careers/art');

        self::assertStringContainsString('<title>Art &amp; Design ·', $this->getResponse()->getContent());
    }
}
