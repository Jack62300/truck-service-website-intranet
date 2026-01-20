<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration: Ajout de la colonne permissions pour le système de permissions granulaires.
 */
final class Version20260120100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add permissions JSON column to user table for granular permission system';
    }

    public function up(Schema $schema): void
    {
        // Ajout de la colonne permissions avec valeur par défaut []
        $this->addSql('ALTER TABLE user ADD permissions JSON NOT NULL DEFAULT \'[]\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user DROP COLUMN permissions');
    }
}
