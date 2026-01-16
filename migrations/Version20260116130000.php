<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Add photos JSON column to controle_vehicule table for multiple image uploads
 */
final class Version20260116130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add photos JSON column to controle_vehicule for multiple image uploads';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE controle_vehicule ADD photos JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE controle_vehicule DROP photos');
    }
}
