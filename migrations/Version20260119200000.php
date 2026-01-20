<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260119200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create site_key table and clean up key table';
    }

    public function up(Schema $schema): void
    {
        // Create site_key table
        $this->addSql('CREATE TABLE site_key (
            id INT AUTO_INCREMENT NOT NULL,
            site_id INT NOT NULL,
            plomb_number VARCHAR(50) DEFAULT NULL,
            label VARCHAR(255) NOT NULL,
            reference VARCHAR(50) NOT NULL,
            INDEX IDX_site_key_site (site_id),
            CONSTRAINT FK_site_key_site FOREIGN KEY (site_id) REFERENCES site (id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Remove columns from key table
        $this->addSql('ALTER TABLE `key` DROP FOREIGN KEY IF EXISTS FK_8A90ABA9F6BD1646');
        $this->addSql('DROP INDEX IF EXISTS IDX_8A90ABA9F6BD1646 ON `key`');
        $this->addSql('ALTER TABLE `key` DROP COLUMN IF EXISTS site_id');
        $this->addSql('ALTER TABLE `key` DROP COLUMN IF EXISTS sector');
        $this->addSql('ALTER TABLE `key` DROP COLUMN IF EXISTS plomb_number');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE site_key');

        $this->addSql('ALTER TABLE `key` ADD site_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE `key` ADD sector VARCHAR(50) NOT NULL DEFAULT \'exploitation\'');
        $this->addSql('ALTER TABLE `key` ADD plomb_number VARCHAR(50) DEFAULT NULL');
    }
}
