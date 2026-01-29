<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260129020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add last_alert_at column to key_loan for periodic alert relaunches';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE key_loan ADD last_alert_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        // Set lastAlertAt for already alerted loans so they get a relance in 1h
        $this->addSql('UPDATE key_loan SET last_alert_at = loaned_at WHERE alert_sent = 1');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE key_loan DROP last_alert_at');
    }
}
