<?php

declare(strict_types=1);

namespace Admin\Service;

use Admin\Form\JobForm;
use Application\Entity\Job;
use Application\Repository\JobRepository;
use Doctrine\ORM\EntityManagerInterface;

use function array_search;
use function iconv;
use function preg_replace;
use function str_replace;
use function strtolower;
use function substr;
use function trim;

/** Every change an admin can make to the roles. */
final class JobEditor
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly JobRepository $jobs,
    ) {
    }

    public function create(JobForm $form): Job
    {
        $job = new Job(
            slug: $this->freeSlug($form->getData()['title']),
            title: '',
            team: '',
            summary: '',
            position: $this->jobs->nextPosition(),
        );
        $form->applyTo($job);
        $this->entityManager->persist($job);
        $this->entityManager->flush();

        return $job;
    }

    /** The slug stays as it was, so links people have already shared keep working. */
    public function update(Job $job, JobForm $form): void
    {
        $wasOpen = $job->isOpen();
        $form->applyTo($job);

        if (! $wasOpen && $job->isOpen()) {
            $job->setPosition($this->jobs->nextPosition());
        }

        $this->entityManager->flush();
    }

    /** Swaps an open role with the one above it (-1) or below it (1). */
    public function move(Job $job, int $offset): void
    {
        $order = $this->jobs->findOpen();
        $from  = array_search($job, $order, true);

        if ($from === false || ! isset($order[$from + $offset])) {
            return;
        }

        [$order[$from], $order[$from + $offset]] = [$order[$from + $offset], $order[$from]];

        foreach ($order as $i => $each) {
            $each->setPosition($i + 1);
        }

        $this->entityManager->flush();
    }

    public function delete(Job $job): void
    {
        $this->entityManager->remove($job);
        $this->entityManager->flush();
    }

    private function freeSlug(string $title): string
    {
        $slug = self::slugify($title);
        $free = $slug;

        for ($n = 2; $this->jobs->findOneBySlug($free) !== null; $n++) {
            $free = "$slug-$n";
        }

        return $free;
    }

    public static function slugify(string $title): string
    {
        // Keeps "C++ Programmer" from turning into "c-programmer".
        $ascii = (string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', str_replace('++', 'pp', $title));
        $slug  = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($ascii)), '-');

        return trim(substr($slug, 0, 100), '-') ?: 'role';
    }
}
