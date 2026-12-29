<?php

declare(strict_types=1);

namespace Admin;

use Admin\Auth\AdminAuth;
use Admin\Auth\LoginThrottle;
use Admin\Auth\RedisLoginThrottle;
use Admin\Command\CreateAdminCommand;
use Admin\Controller\AuthController;
use Admin\Controller\JobController;
use Admin\Service\JobEditor;
use Application\Repository\JobRepository;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;
use Laminas\Session\ManagerInterface;
use Laminas\Session\Storage\SessionArrayStorage;
use Psr\Container\ContainerInterface;

$jobRoute = static fn (string $path, string $action): array => [
    'type'    => Segment::class,
    'options' => [
        'route'       => $path,
        'constraints' => ['id' => '[1-9][0-9]{0,8}'],
        'defaults'    => ['action' => $action],
    ],
];
$authRoute = static fn (string $path, string $action): array => [
    'type'    => Literal::class,
    'options' => [
        'route'    => $path,
        'defaults' => ['controller' => AuthController::class, 'action' => $action],
    ],
];

return [
    'router' => [
        'routes' => [
            // Auth\Guard asks for a login on every route in here, apart from admin/login.
            'admin' => [
                'type'          => Literal::class,
                'options'       => [
                    'route'    => '/admin',
                    'defaults' => ['controller' => JobController::class, 'action' => 'index'],
                ],
                'may_terminate' => true,
                'child_routes'  => [
                    'login'  => $authRoute('/login', 'login'),
                    'logout' => $authRoute('/logout', 'logout'),
                    'add'    => $jobRoute('/roles/new', 'add'),
                    'edit'   => $jobRoute('/roles/:id', 'edit'),
                    'move'   => $jobRoute('/roles/:id/move', 'move'),
                    'delete' => $jobRoute('/roles/:id/delete', 'delete'),
                ],
            ],
        ],
    ],
    'controllers' => [
        'factories' => [
            AuthController::class => static fn (ContainerInterface $c) => new AuthController($c->get(AdminAuth::class)),
            JobController::class  => static fn (ContainerInterface $c) => new JobController(
                $c->get(JobRepository::class),
                $c->get(JobEditor::class),
            ),
        ],
    ],
    'service_manager' => [
        'factories' => [
            AdminAuth::class => static fn (ContainerInterface $c) => new AdminAuth(
                $c->get(EntityManager::class),
                $c->get(ManagerInterface::class),
                $c->get(LoginThrottle::class),
            ),
            LoginThrottle::class => static fn () => new RedisLoginThrottle(getenv('REDIS_HOST') ?: '127.0.0.1'),
            JobEditor::class => static fn (ContainerInterface $c) => new JobEditor(
                $c->get(EntityManager::class),
                $c->get(JobRepository::class),
            ),
            CreateAdminCommand::class => static fn (ContainerInterface $c) => new CreateAdminCommand(
                $c->get(EntityManager::class),
            ),
        ],
    ],
    'laminas-cli' => [
        'commands' => ['app:create-admin' => CreateAdminCommand::class],
    ],
    'session_config' => [
        'name'            => 'studio_admin',
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
        // Local development runs over plain HTTP. Anywhere else, the cookie needs HTTPS.
        'cookie_secure'   => ! getenv('APP_DEBUG'),
        'use_strict_mode' => true,
        'gc_maxlifetime'  => 7200,
    ],
    'session_storage' => ['type' => SessionArrayStorage::class],
    'doctrine' => [
        'driver' => [
            'admin_entities' => [
                'class' => AttributeDriver::class,
                'paths' => [__DIR__ . '/../src/Entity'],
            ],
            'orm_default' => [
                'drivers' => ['Admin\Entity' => 'admin_entities'],
            ],
        ],
    ],
    'view_manager' => [
        'template_path_stack' => [__DIR__ . '/../view'],
    ],
];
