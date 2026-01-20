<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration: Add allowed_sectors column to user table
 */
final class Version20260119161000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add allowed_sectors column to user table for sector-based login';
    }

    public function up(Schema $schema): void
    {
        // Add allowed_sectors column (JSON type, not null)
        $this->addSql('ALTER TABLE user ADD allowed_sectors JSON NOT NULL');

        // Update all existing users to have exploitation access by default
        $this->addSql('UPDATE user SET allowed_sectors = \'["exploitation"]\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user DROP COLUMN allowed_sectors');
    }
}
