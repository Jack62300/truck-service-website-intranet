<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260208100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create device_tokens table for FCM push notifications';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE device_tokens (
            id INT AUTO_INCREMENT NOT NULL,
            fcm_token VARCHAR(500) NOT NULL,
            device_name VARCHAR(100) NOT NULL DEFAULT \'Unknown\',
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            UNIQUE INDEX UNIQ_DEVICE_TOKENS_FCM (fcm_token),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE device_tokens');
    }
}
