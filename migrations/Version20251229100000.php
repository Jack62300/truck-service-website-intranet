<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251229100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout du DEFAULT PENDING sur user.control_status (alignement PHP / BDD)';
    }

    public function up(Schema $schema): void
    {
        // MySQL STRICT / Scalingo compatible
        $this->addSql("
            ALTER TABLE user
            MODIFY control_status VARCHAR(50)
            NOT NULL
            DEFAULT 'PENDING'
        ");
    }

    public function down(Schema $schema): void
    {
        // rollback (on enlève seulement le DEFAULT)
        $this->addSql("
            ALTER TABLE user
            MODIFY control_status VARCHAR(50)
            NOT NULL
        ");
    }
}
