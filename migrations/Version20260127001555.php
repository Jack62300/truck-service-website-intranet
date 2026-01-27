<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Add min_hours and max_hours fields to parking_rate table
 */
final class Version20260127001555 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add min_hours and max_hours fields to parking_rate table for hours calculation';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE parking_rate ADD min_hours INT DEFAULT NULL, ADD max_hours INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE parking_rate DROP min_hours, DROP max_hours');
    }
}
