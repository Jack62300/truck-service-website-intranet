<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260106000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create action_log table for logging user actions';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE action_log (
            id INT AUTO_INCREMENT NOT NULL,
            user_id INT NOT NULL,
            action_type VARCHAR(100) NOT NULL,
            description VARCHAR(255) NOT NULL,
            details LONGTEXT DEFAULT NULL,
            entity_type VARCHAR(100) DEFAULT NULL,
            entity_id INT DEFAULT NULL,
            ip_address VARCHAR(45) NOT NULL,
            user_agent VARCHAR(255) DEFAULT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            is_admin TINYINT(1) DEFAULT 0 NOT NULL,
            INDEX IDX_A6FEE61EA76ED395 (user_id),
            INDEX idx_created_at (created_at),
            INDEX idx_action_type (action_type),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE action_log ADD CONSTRAINT FK_A6FEE61EA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE action_log DROP FOREIGN KEY FK_A6FEE61EA76ED395');
        $this->addSql('DROP TABLE action_log');
    }
}
