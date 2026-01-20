<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260119180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add sector column to key and passage_consigne tables';
    }

    public function up(Schema $schema): void
    {
        // Add sector column to key table
        $this->addSql('ALTER TABLE `key` ADD sector VARCHAR(50) NOT NULL DEFAULT \'exploitation\'');

        // Add sector column to passage_consigne table
        $this->addSql('ALTER TABLE passage_consigne ADD sector VARCHAR(50) NOT NULL DEFAULT \'exploitation\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `key` DROP COLUMN sector');
        $this->addSql('ALTER TABLE passage_consigne DROP COLUMN sector');
    }
}
