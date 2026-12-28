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

    public function findOneBySlug(string $slug): ?Job
    {
        return $this->findOneBy(['slug' => $slug]);
    }
}
