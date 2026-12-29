<?php

declare(strict_types=1);

namespace Application\Entity;

use Application\Repository\JobRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: JobRepository::class)]
#[ORM\Table(name: 'job')]
#[ORM\Index(name: 'job_status_position_idx', columns: ['status', 'position'])]
class Job
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 16, enumType: JobStatus::class)]
    private JobStatus $status = JobStatus::Open;

    /**
     * @param list<string> $requirements
     * @param list<string> $bonuses
     */
    public function __construct(
        #[ORM\Column(type: Types::STRING, length: 120, unique: true)]
        private string $slug,
        #[ORM\Column(type: Types::STRING, length: 160)]
        private string $title,
        #[ORM\Column(type: Types::STRING, length: 80)]
        private string $team,
        #[ORM\Column(type: Types::TEXT)]
        private string $summary,
        #[ORM\Column(type: Types::JSON)]
        private array $requirements = [],
        #[ORM\Column(type: Types::JSON)]
        private array $bonuses = [],
        #[ORM\Column(type: Types::INTEGER)]
        private int $position = 0,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getTeam(): string
    {
        return $this->team;
    }

    public function getSummary(): string
    {
        return $this->summary;
    }

    /** @return list<string> */
    public function getRequirements(): array
    {
        return $this->requirements;
    }

    /** @return list<string> */
    public function getBonuses(): array
    {
        return $this->bonuses;
    }

    public function isOpen(): bool
    {
        return $this->status === JobStatus::Open;
    }

    /**
     * @param list<string> $requirements
     * @param list<string> $bonuses
     */
    public function update(
        string $title,
        string $team,
        string $summary,
        array $requirements,
        array $bonuses,
    ): void {
        $this->title        = $title;
        $this->team         = $team;
        $this->summary      = $summary;
        $this->requirements = $requirements;
        $this->bonuses      = $bonuses;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function open(): void
    {
        $this->status = JobStatus::Open;
    }

    public function close(): void
    {
        $this->status = JobStatus::Closed;
    }
}
