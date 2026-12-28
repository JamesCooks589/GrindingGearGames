<?php

declare(strict_types=1);

namespace Application\Command;

use Application\Entity\Job;
use Application\Repository\JobRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Adds the sample roles. Safe to run again: roles that already exist are left alone. */
#[AsCommand(name: 'app:seed-jobs', description: 'Add the sample roles to the database')]
final class SeedJobsCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly JobRepository $jobs,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $added = 0;

        foreach (self::sampleJobs() as $job) {
            if ($this->jobs->findOneBySlug($job->getSlug()) === null) {
                $this->entityManager->persist($job);
                $added++;
            }
        }

        $this->entityManager->flush();
        $output->writeln("Added $added role(s).");

        return Command::SUCCESS;
    }

    /**
     * Shortened from the roles on grindinggear.com/?page=careers, December 2026.
     *
     * @return list<Job>
     */
    private static function sampleJobs(): array
    {
        return [
            new Job(
                slug: 'web-programmer',
                title: 'Web Programmer',
                team: 'Web',
                summary: 'A full stack programmer to join the Path of Exile development team.',
                requirements: [
                    'Experience with PHP MVC and ORM frameworks, preferably Zend Framework, Laminas or Doctrine',
                    'Front-end JavaScript and CSS or SASS',
                    'Two years of commercial web programming',
                ],
                bonuses: [
                    'Linux and command-line tools', 'SQL', 'API design', 'Payment systems',
                    'RequireJS', 'Nginx', 'Redis', 'Path of Exile',
                ],
                position: 1,
            ),
            new Job(
                slug: 'vfx-artist',
                title: 'VFX Artist',
                team: 'Art',
                summary: 'Real-time effects for a dark and gritty world, from concept to implementation.',
                requirements: [
                    'Three years of experience creating VFX for games',
                    'Real-time effects work across a wide range of software',
                    'A strong eye for lighting, value, colour and detail',
                    'A portfolio or reel',
                ],
                position: 2,
            ),
            new Job(
                slug: 'customer-support',
                title: 'Customer Support',
                team: 'Support',
                summary: 'Full-time help for players, across a wide variety of customer service tasks.',
                requirements: [
                    'Exceptional communication, with a high level of written and spoken English',
                    'Able to multitask and prioritise',
                    'Excellent computer and technical skills',
                    'Experience with online games',
                    'New Zealand citizen or resident, or Australian citizen, living in either country',
                ],
                position: 3,
            ),
        ];
    }
}
