<?php

declare(strict_types=1);

namespace AdminTest;

use Admin\Command\CreateAdminCommand;
use Admin\Entity\AdminUser;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class CreateAdminCommandTest extends AdminTestCase
{
    public function testCreatesAnAdminWithAHashedPassword(): void
    {
        self::assertSame(Command::SUCCESS, $this->runCommand(self::EMAIL, self::PASSWORD));
        self::assertTrue($this->admin()->hasPassword(self::PASSWORD));
    }

    public function testResetsThePasswordOfAnExistingAdmin(): void
    {
        $this->save(new AdminUser(self::EMAIL, 'the old password'));

        self::assertSame(Command::SUCCESS, $this->runCommand(self::EMAIL, self::PASSWORD));
        self::assertTrue($this->admin()->hasPassword(self::PASSWORD));
    }

    public function testRejectsAShortPasswordAndABadEmail(): void
    {
        self::assertSame(Command::INVALID, $this->runCommand(self::EMAIL, 'short'));
        self::assertSame(Command::INVALID, $this->runCommand('not an email', self::PASSWORD));
        self::assertNull($this->admin());
    }

    private function runCommand(string $email, string $password): int
    {
        $tester = new CommandTester($this->getApplicationServiceLocator()->get(CreateAdminCommand::class));

        return $tester->setInputs([$password])->execute(['email' => $email]);
    }

    private function admin(): ?AdminUser
    {
        $this->entityManager->clear();

        return $this->entityManager->getRepository(AdminUser::class)->findOneBy(['email' => self::EMAIL]);
    }
}
