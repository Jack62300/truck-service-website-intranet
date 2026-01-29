<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260129110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create emergency_qr_alert_read table for mark-read tracking';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE emergency_qr_alert_read (
            id INT AUTO_INCREMENT NOT NULL,
            emergency_qr_alert_id INT NOT NULL,
            user_id INT NOT NULL,
            read_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_emergency_qr_read_alert (emergency_qr_alert_id),
            INDEX IDX_emergency_qr_read_user (user_id),
            INDEX idx_emergency_qr_read_at (read_at),
            UNIQUE INDEX uniq_emergency_qr_alert_user (emergency_qr_alert_id, user_id),
            PRIMARY KEY(id),
            CONSTRAINT FK_emergency_qr_read_alert FOREIGN KEY (emergency_qr_alert_id) REFERENCES emergency_qr_alert (id) ON DELETE CASCADE,
            CONSTRAINT FK_emergency_qr_read_user FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE emergency_qr_alert_read');
    }
}
