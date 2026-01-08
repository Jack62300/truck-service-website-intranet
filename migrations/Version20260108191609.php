<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260108191609 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add remember_me token table for "Stay logged in" functionality';
    }

    public function up(Schema $schema): void
    {
        // Table pour les tokens "Rester connecté"
        $this->addSql('CREATE TABLE rememberme_token (
            series VARCHAR(88) NOT NULL,
            value VARCHAR(88) NOT NULL,
            lastUsed DATETIME NOT NULL,
            class VARCHAR(100) NOT NULL,
            username VARCHAR(200) NOT NULL,
            PRIMARY KEY (series)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE rememberme_token');
    }
}
