<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the job table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE job (
                id INT AUTO_INCREMENT NOT NULL,
                status VARCHAR(16) NOT NULL,
                slug VARCHAR(120) NOT NULL,
                title VARCHAR(160) NOT NULL,
                team VARCHAR(80) NOT NULL,
                summary LONGTEXT NOT NULL,
                requirements JSON NOT NULL,
                bonuses JSON NOT NULL,
                position INT NOT NULL,
                UNIQUE INDEX UNIQ_FBD8E0F8989D9B62 (slug),
                INDEX job_status_position_idx (status, position),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB
            SQL);
    }

    public function isTransactional(): bool
    {
        // MySQL commits table changes straight away, so a transaction can't undo them.
        return false;
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE job');
    }
}
