<?php

declare(strict_types=1);

namespace Application;

use Application\Command\SeedJobsCommand;
use Application\Controller\IndexController;
use Application\Controller\JobController;
use Application\Entity\Job;
use Application\Repository\JobRepository;
use Application\View\PassiveWeb;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;
use Psr\Container\ContainerInterface;

return [
    'router' => [
        'routes' => [
            'home' => [
                'type'    => Literal::class,
                'options' => [
                    'route'    => '/',
                    'defaults' => ['controller' => IndexController::class, 'action' => 'index'],
                ],
            ],
            'job' => [
                'type'    => Segment::class,
                'options' => [
                    'route'       => '/careers/:slug',
                    'constraints' => ['slug' => '[a-z0-9-]+'],
                    'defaults'    => ['controller' => JobController::class, 'action' => 'view'],
                ],
            ],
        ],
    ],
    'controllers' => [
        'factories' => [
            IndexController::class => static fn (ContainerInterface $c) => new IndexController(
                $c->get(JobRepository::class),
            ),
            JobController::class => static fn (ContainerInterface $c) => new JobController(
                $c->get(JobRepository::class),
            ),
        ],
    ],
    'service_manager' => [
        'factories' => [
            JobRepository::class => static fn (ContainerInterface $c) => $c
                ->get(EntityManager::class)
                ->getRepository(Job::class),
            SeedJobsCommand::class => static fn (ContainerInterface $c) => new SeedJobsCommand(
                $c->get(EntityManager::class),
                $c->get(JobRepository::class),
            ),
        ],
    ],
    'laminas-cli' => [
        'commands' => ['app:seed-jobs' => SeedJobsCommand::class],
    ],
    'doctrine' => [
        'driver' => [
            'application_entities' => [
                'class' => AttributeDriver::class,
                'paths' => [__DIR__ . '/../src/Entity'],
            ],
            'orm_default' => [
                'drivers' => ['Application\Entity' => 'application_entities'],
            ],
        ],
    ],
    'view_helpers' => [
        'invokables' => ['passiveWeb' => PassiveWeb::class],
    ],
    'view_manager' => [
        'display_not_found_reason' => (bool) getenv('APP_DEBUG'),
        'display_exceptions'       => (bool) getenv('APP_DEBUG'),
        'doctype'                  => 'HTML5',
        'not_found_template'       => 'error/404',
        'exception_template'       => 'error/index',
        'template_path_stack'      => [__DIR__ . '/../view'],
    ],
];
