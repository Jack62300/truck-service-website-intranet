<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251224122103 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Stabilisation TaskBoard – index unique déjà existant';
    }

    public function up(Schema $schema): void
    {
        // ⚠️ L’index uniq_board_date_shift EXISTE DÉJÀ
        // 👉 On ne le recrée PAS

        // On s’assure uniquement que run_date est nullable
        $this->addSql('ALTER TABLE task CHANGE run_date run_date DATE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // Rollback minimal
        $this->addSql('ALTER TABLE task CHANGE run_date run_date DATE NOT NULL');
    }
}
