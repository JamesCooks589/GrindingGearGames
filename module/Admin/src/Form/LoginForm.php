<?php

declare(strict_types=1);

namespace Admin\Form;

use Laminas\Filter\StringTrim;
use Laminas\Form\Element\Password;
use Laminas\Form\Element\Text;
use Laminas\InputFilter\InputFilterProviderInterface;
use Laminas\Validator\NotEmpty;

final class LoginForm extends CsrfForm implements InputFilterProviderInterface
{
    public function __construct()
    {
        parent::__construct();

        $this->add([
            'type'       => Text::class,
            'name'       => 'email',
            'options'    => ['label' => 'Email'],
            'attributes' => ['id' => 'email', 'autocomplete' => 'username', 'inputmode' => 'email'],
        ]);
        $this->add([
            'type'       => Password::class,
            'name'       => 'password',
            'options'    => ['label' => 'Password'],
            'attributes' => ['id' => 'password', 'autocomplete' => 'current-password'],
        ]);
    }

    /** @return array<string, mixed> */
    public function getInputFilterSpecification(): array
    {
        $required = static fn (string $message): array => [
            'name'    => NotEmpty::class,
            'options' => ['messages' => [NotEmpty::IS_EMPTY => $message]],
        ];

        return [
            'email'    => [
                'required'   => true,
                'filters'    => [['name' => StringTrim::class]],
                'validators' => [$required('Enter your email.')],
            ],
            'password' => ['required' => true, 'validators' => [$required('Enter your password.')]],
        ];
    }
}
