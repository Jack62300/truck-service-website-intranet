<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration: Add sector field to patrol_route table for separating routes by sector (exploitation/securite)
 */
final class Version20260119160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add sector column to patrol_route table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE patrol_route ADD sector VARCHAR(50) NOT NULL DEFAULT \'exploitation\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE patrol_route DROP COLUMN sector');
    }
}
