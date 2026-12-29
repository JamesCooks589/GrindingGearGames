<?php

declare(strict_types=1);

namespace Admin\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

use function mb_strtolower;
use function password_hash;
use function password_needs_rehash;
use function password_verify;
use function trim;

use const PASSWORD_DEFAULT;

#[ORM\Entity]
#[ORM\Table(name: 'admin_user')]
#[ORM\UniqueConstraint(name: 'admin_user_email_uniq', columns: ['email'])]
class AdminUser
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 190)]
    private string $email;

    #[ORM\Column(name: 'password_hash', type: Types::STRING, length: 255)]
    private string $passwordHash;

    public function __construct(string $email, #[\SensitiveParameter] string $password)
    {
        $this->email = self::normaliseEmail($email);
        $this->setPassword($password);
    }

    public static function normaliseEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setPassword(#[\SensitiveParameter] string $password): void
    {
        $this->passwordHash = password_hash($password, PASSWORD_DEFAULT);
    }

    public function hasPassword(#[\SensitiveParameter] string $password): bool
    {
        return password_verify($password, $this->passwordHash);
    }

    public function needsRehash(): bool
    {
        return password_needs_rehash($this->passwordHash, PASSWORD_DEFAULT);
    }
}
