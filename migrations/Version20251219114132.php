<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251219114132 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE task DROP notif60_sent, DROP notif30_sent, DROP notif5_sent, DROP start_reason, CHANGE locked locked TINYINT NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE task ADD notif60_sent TINYINT DEFAULT 0 NOT NULL, ADD notif30_sent TINYINT DEFAULT 0 NOT NULL, ADD notif5_sent TINYINT DEFAULT 0 NOT NULL, ADD start_reason LONGTEXT DEFAULT NULL, CHANGE locked locked TINYINT DEFAULT 0 NOT NULL');
    }
}
