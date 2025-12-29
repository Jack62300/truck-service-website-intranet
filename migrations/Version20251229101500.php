<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251229103000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Alignement schéma prod : index TaskBoard + suppression control_status obsolète sur task';
    }

    public function up(Schema $schema): void
    {
        // 1️⃣ Index unique requis par le mapping TaskBoard
        $this->addSql("
            CREATE UNIQUE INDEX uniq_board_date_shift
            ON task_board (board_date, shift)
        ");

        // 2️⃣ Suppression UNIQUEMENT de la colonne obsolète
        $this->addSql("
            ALTER TABLE task
            DROP COLUMN control_status
        ");
    }

    public function down(Schema $schema): void
    {
        // Rollback index
        $this->addSql("
            DROP INDEX uniq_board_date_shift ON task_board
        ");

        // Rollback colonne supprimée
        $this->addSql("
            ALTER TABLE task
            ADD control_status VARCHAR(50) NULL
        ");
    }
}
