<?php

declare(strict_types=1);

namespace Admin\Form;

use Laminas\Form\Element\Csrf;
use Laminas\Form\Form;
use Laminas\Validator\Csrf as CsrfValidator;

/** A form that only accepts submissions from our own pages. On its own, it backs the one-button forms. */
class CsrfForm extends Form
{
    public function __construct()
    {
        parent::__construct();

        $this->add([
            'type'    => Csrf::class,
            'name'    => 'csrf',
            'options' => [
                'csrf_options' => [
                    'timeout'  => 7200,
                    'messages' => [
                        CsrfValidator::NOT_SAME => 'This form expired. Check your changes and send it again.',
                    ],
                ],
            ],
        ]);
    }
}
