<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251229123000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Alignement table shift_override avec mapping Doctrine (rename date, enabled, index unique)';
    }

    public function up(Schema $schema): void
    {
        // Alignement structure
        $this->addSql("
            ALTER TABLE shift_override
                ADD enabled TINYINT(1) NOT NULL,
                DROP delay_hours,
                CHANGE date override_date DATE NOT NULL
        ");

        // Index unique conforme au mapping
        $this->addSql("
            CREATE UNIQUE INDEX uniq_shift_override_date_shift
            ON shift_override (override_date, shift)
        ");
    }

    public function down(Schema $schema): void
    {
        // Rollback structure minimale
        $this->addSql("
            DROP INDEX uniq_shift_override_date_shift ON shift_override
        ");

        $this->addSql("
            ALTER TABLE shift_override
                DROP enabled,
                ADD delay_hours INT DEFAULT NULL,
                CHANGE override_date date DATE NOT NULL
        ");
    }
}
