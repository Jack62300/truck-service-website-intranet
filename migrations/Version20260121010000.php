<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260121010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add permissions column to user table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user ADD permissions JSON DEFAULT NULL');
        $this->addSql('UPDATE user SET permissions = \'[]\' WHERE permissions IS NULL');
        $this->addSql('ALTER TABLE user MODIFY permissions JSON NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user DROP permissions');
    }
}
