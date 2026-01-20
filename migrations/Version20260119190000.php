<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260119190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add site_id foreign key to key table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `key` ADD site_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE `key` ADD CONSTRAINT FK_8A90ABA9F6BD1646 FOREIGN KEY (site_id) REFERENCES site (id)');
        $this->addSql('CREATE INDEX IDX_8A90ABA9F6BD1646 ON `key` (site_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `key` DROP FOREIGN KEY FK_8A90ABA9F6BD1646');
        $this->addSql('DROP INDEX IDX_8A90ABA9F6BD1646 ON `key`');
        $this->addSql('ALTER TABLE `key` DROP site_id');
    }
}
