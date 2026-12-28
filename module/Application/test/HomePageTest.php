<?php

declare(strict_types=1);

namespace ApplicationTest;

use Application\Controller\IndexController;
use Application\Entity\Job;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Tools\SchemaTool;
use Laminas\Test\PHPUnit\Controller\AbstractHttpControllerTestCase;

final class HomePageTest extends AbstractHttpControllerTestCase
{
    private EntityManager $entityManager;

    protected function setUp(): void
    {
        $config = require __DIR__ . '/../../../config/application.config.php';
        $config['module_listener_options']['config_glob_paths'][] = __DIR__ . '/config/*.php';
        $this->setApplicationConfig($config);
        parent::setUp();

        $this->entityManager = $this->getApplicationServiceLocator()->get(EntityManager::class);
        (new SchemaTool($this->entityManager))->createSchema(
            $this->entityManager->getMetadataFactory()->getAllMetadata(),
        );
    }

    public function testListsOpenRolesInOrder(): void
    {
        $this->save(self::job('second', 'Second role', 2), self::job('first', 'First role', 1));

        $this->dispatch('/');

        $this->assertResponseStatusCode(200);
        $this->assertControllerName(IndexController::class);
        $this->assertQueryCount('.role', 2);
        $this->assertQueryContentContains('.role:first-child .role__title', 'First role');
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

    private static function job(string $slug, string $title, int $position = 0): Job
    {
        return new Job($slug, $title, 'Web', 'A summary.', ['A requirement'], [], $position);
    }

    private function save(Job ...$jobs): void
    {
        foreach ($jobs as $job) {
            $this->entityManager->persist($job);
        }
        $this->entityManager->flush();
        $this->entityManager->clear();
    }
}
