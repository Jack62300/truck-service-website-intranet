<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260119191000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add plomb_number column to key table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `key` ADD plomb_number VARCHAR(50) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `key` DROP plomb_number');
    }
}
