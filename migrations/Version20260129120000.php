<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260129120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add alert_sent_at to site_activity for single inactivity email';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_activity ADD alert_sent_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_activity DROP COLUMN alert_sent_at');
    }
}
