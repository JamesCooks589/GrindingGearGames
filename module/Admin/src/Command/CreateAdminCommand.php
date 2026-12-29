<?php

declare(strict_types=1);

namespace Admin\Command;

use Admin\Entity\AdminUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

use function filter_var;
use function mb_strlen;
use function strlen;

use const FILTER_VALIDATE_EMAIL;

#[AsCommand(name: 'app:create-admin', description: 'Create an admin login, or reset its password')]
final class CreateAdminCommand extends Command
{
    private const MIN_CHARACTERS = 12;
    /** Bcrypt ignores anything past this. */
    private const MAX_BYTES = 72;

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'The email address to log in with');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io    = new SymfonyStyle($input, $output);
        $email = AdminUser::normaliseEmail($input->getArgument('email'));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
            $io->error('That is not a valid email address.');
            return Command::INVALID;
        }

        $password = (string) $io->askHidden('Password (at least ' . self::MIN_CHARACTERS . ' characters)');

        if (mb_strlen($password) < self::MIN_CHARACTERS || strlen($password) > self::MAX_BYTES) {
            $io->error('Use a password of ' . self::MIN_CHARACTERS . ' to ' . self::MAX_BYTES . ' characters.');
            return Command::INVALID;
        }

        $admin = $this->entityManager->getRepository(AdminUser::class)->findOneBy(['email' => $email]);

        if ($admin === null) {
            $this->entityManager->persist(new AdminUser($email, $password));
            $message = "Created $email. Log in at /admin.";
        } else {
            $admin->setPassword($password);
            $message = "Changed the password for $email.";
        }

        $this->entityManager->flush();
        $io->success($message);

        return Command::SUCCESS;
    }
}
