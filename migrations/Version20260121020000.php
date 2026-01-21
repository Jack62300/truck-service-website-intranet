<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260121020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add allowed_sectors column to user table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user ADD allowed_sectors JSON DEFAULT NULL');
        $this->addSql('UPDATE user SET allowed_sectors = \'["exploitation"]\' WHERE allowed_sectors IS NULL');
        $this->addSql('ALTER TABLE user MODIFY allowed_sectors JSON NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user DROP allowed_sectors');
    }
}
