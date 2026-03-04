<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260216100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create plate_history table for license plate autocomplete';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE plate_history (id INT AUTO_INCREMENT NOT NULL, plate VARCHAR(20) NOT NULL, usage_count INT NOT NULL, last_used_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_PLATE (plate), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE plate_history');
    }
}
