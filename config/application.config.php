<?php

declare(strict_types=1);

return [
    'modules' => [
        'Laminas\Router',
        'Laminas\Validator',
        'Laminas\Cache',
        'Laminas\Cache\Storage\Adapter\Memory',
        'Laminas\Form',
        'Laminas\Hydrator',
        'Laminas\InputFilter',
        'Laminas\Filter',
        'Laminas\Paginator',
        'Laminas\Session',
        'Laminas\Mvc\Plugin\FlashMessenger',
        'DoctrineModule',
        'DoctrineORMModule',
        'Application',
        'Admin',
    ],
    'module_listener_options' => [
        'module_paths'      => ['./module', './vendor'],
        'config_glob_paths' => [__DIR__ . '/autoload/{,*.}{global,local}.php'],
    ],
];
