<?php

declare(strict_types=1);

namespace Application\Repository;

use Application\Entity\Job;
use Application\Entity\JobStatus;
use Doctrine\ORM\EntityRepository;

/** @extends EntityRepository<Job> */
class JobRepository extends EntityRepository
{
    /** @return list<Job> */
    public function findOpen(): array
    {
        return $this->findBy(['status' => JobStatus::Open], ['position' => 'ASC', 'title' => 'ASC']);
    }

    /** @return list<Job> */
    public function findClosed(): array
    {
        return $this->findBy(['status' => JobStatus::Closed], ['title' => 'ASC']);
    }

    /** @return list<string> */
    public function findTeams(): array
    {
        return $this->createQueryBuilder('job')
            ->select('DISTINCT job.team')
            ->orderBy('job.team')
            ->getQuery()
            ->getSingleColumnResult();
    }

    /** The position that puts a role after all the others. */
    public function nextPosition(): int
    {
        return 1 + (int) $this->createQueryBuilder('job')
            ->select('MAX(job.position)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findOneBySlug(string $slug): ?Job
    {
        return $this->findOneBy(['slug' => $slug]);
    }
}
