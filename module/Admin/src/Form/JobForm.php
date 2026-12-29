<?php

declare(strict_types=1);

namespace Admin\Form;

use Application\Entity\Job;
use Application\Entity\JobStatus;
use Laminas\Filter\StringTrim;
use Laminas\Form\Element\Radio;
use Laminas\Form\Element\Text;
use Laminas\Form\Element\Textarea;
use Laminas\InputFilter\InputFilterProviderInterface;
use Laminas\Validator\NotEmpty;
use Laminas\Validator\StringLength;

use function array_filter;
use function array_map;
use function array_unshift;
use function array_values;
use function implode;
use function preg_split;
use function trim;

/** Adds and edits a role. Lists are edited as text, with one item on each line. */
final class JobForm extends CsrfForm implements InputFilterProviderInterface
{
    public function __construct()
    {
        parent::__construct();

        $this->add([
            'type'       => Text::class,
            'name'       => 'title',
            'options'    => ['label' => 'Title'],
            'attributes' => ['id' => 'title'],
        ]);
        $this->add([
            'type'       => Text::class,
            'name'       => 'team',
            'options'    => ['label' => 'Team', 'hint' => 'For example, Web or Art.'],
            'attributes' => ['id' => 'team', 'list' => 'teams', 'autocomplete' => 'off'],
        ]);
        $this->add([
            'type'       => Textarea::class,
            'name'       => 'summary',
            'options'    => ['label' => 'Summary', 'hint' => 'One or two sentences, shown at the top of the role.'],
            'attributes' => ['id' => 'summary', 'rows' => 3],
        ]);
        $this->add([
            'type'       => Textarea::class,
            'name'       => 'requirements',
            'options'    => ['label' => 'What they’ll need', 'hint' => 'Put each one on its own line.'],
            'attributes' => ['id' => 'requirements', 'rows' => 7],
        ]);
        $this->add([
            'type'       => Textarea::class,
            'name'       => 'bonuses',
            'options'    => ['label' => 'Nice to have (optional)', 'hint' => 'Put each one on its own line.'],
            'attributes' => ['id' => 'bonuses', 'rows' => 7],
        ]);
        $this->add([
            'type'       => Radio::class,
            'name'       => 'status',
            'options'    => [
                'label'         => 'Status',
                'value_options' => [
                    JobStatus::Open->value   => 'Open: anyone can see it',
                    JobStatus::Closed->value => 'Closed: hidden from the site',
                ],
            ],
            'attributes' => ['value' => JobStatus::Closed->value],
        ]);
    }

    /** @return array<string, mixed> */
    public function getInputFilterSpecification(): array
    {
        return [
            'title'        => self::text('Enter a title.', 160),
            'team'         => self::text('Enter a team.', 80),
            'summary'      => self::text('Enter a summary.', 1000),
            'requirements' => self::text('Enter at least one thing they’ll need.', 5000),
            'bonuses'      => self::text(null, 5000),
        ];
    }

    public function fillFrom(Job $job): void
    {
        $this->setData([
            'title'        => $job->getTitle(),
            'team'         => $job->getTeam(),
            'summary'      => $job->getSummary(),
            'requirements' => implode("\n", $job->getRequirements()),
            'bonuses'      => implode("\n", $job->getBonuses()),
            'status'       => ($job->isOpen() ? JobStatus::Open : JobStatus::Closed)->value,
        ]);
    }

    /** Copies a valid submission onto a role. */
    public function applyTo(Job $job): void
    {
        $data = $this->getData();

        $job->update(
            title: $data['title'],
            team: $data['team'],
            summary: $data['summary'],
            requirements: self::lines($data['requirements']),
            bonuses: self::lines($data['bonuses'] ?? ''),
        );

        if ($data['status'] === JobStatus::Open->value) {
            $job->open();
        } else {
            $job->close();
        }
    }

    /** @return list<string> */
    private static function lines(string $text): array
    {
        return array_values(array_filter(
            array_map(trim(...), preg_split('/\R/', $text)),
            static fn (string $line): bool => $line !== '',
        ));
    }

    /** @return array<string, mixed> */
    private static function text(?string $emptyMessage, int $max): array
    {
        $validators = [[
            'name'    => StringLength::class,
            'options' => [
                'max'      => $max,
                'encoding' => 'UTF-8',
                'messages' => [StringLength::TOO_LONG => "Keep this to $max characters or fewer."],
            ],
        ]];

        if ($emptyMessage !== null) {
            array_unshift($validators, [
                'name'                   => NotEmpty::class,
                'break_chain_on_failure' => true,
                'options'                => ['messages' => [NotEmpty::IS_EMPTY => $emptyMessage]],
            ]);
        }

        return [
            'required'   => $emptyMessage !== null,
            'filters'    => [['name' => StringTrim::class]],
            'validators' => $validators,
        ];
    }
}
