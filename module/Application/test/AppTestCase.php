<?php

declare(strict_types=1);

namespace ApplicationTest;

use Application\Entity\Job;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Tools\SchemaTool;
use Laminas\Test\PHPUnit\Controller\AbstractHttpControllerTestCase;

/** Runs the whole app against an empty in-memory database. */
abstract class AppTestCase extends AbstractHttpControllerTestCase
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

    protected static function job(string $slug, string $title, int $position = 0): Job
    {
        return new Job($slug, $title, 'Web', 'A summary.', ['A requirement'], [], $position);
    }

    protected function save(Job ...$jobs): void
    {
        foreach ($jobs as $job) {
            $this->entityManager->persist($job);
        }
        $this->entityManager->flush();
        $this->entityManager->clear();
    }
}
