<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251229093000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout colonne control_status sur user (fix prod Scalingo)';
    }

    public function up(Schema $schema): void
    {
        // MySQL / Scalingo safe
        $this->addSql("
            ALTER TABLE user
            ADD COLUMN control_status VARCHAR(50) NOT NULL DEFAULT 'PENDING'
        ");
    }

    public function down(Schema $schema): void
    {
        // rollback explicite (optionnel)
        $this->addSql("
            ALTER TABLE user
            DROP COLUMN control_status
        ");
    }
}
