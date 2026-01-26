<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Create push_subscription table for FCM notifications
 */
final class Version20260126150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create push_subscription table for Firebase Cloud Messaging';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE push_subscription (
            id INT AUTO_INCREMENT NOT NULL,
            user_id INT DEFAULT NULL,
            endpoint VARCHAR(500) NOT NULL,
            p256dh_key VARCHAR(255) DEFAULT NULL,
            auth_token VARCHAR(255) DEFAULT NULL,
            fcm_token VARCHAR(500) DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            last_used_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            user_agent VARCHAR(255) DEFAULT NULL,
            device_type VARCHAR(50) DEFAULT NULL,
            INDEX IDX_A3C664D3A76ED395 (user_id),
            INDEX idx_push_endpoint (endpoint(255)),
            INDEX idx_push_active (is_active),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE push_subscription ADD CONSTRAINT FK_A3C664D3A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE push_subscription DROP FOREIGN KEY FK_A3C664D3A76ED395');
        $this->addSql('DROP TABLE push_subscription');
    }
}
