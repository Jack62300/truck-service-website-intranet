<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260129100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add reason field to emergency_qr_alert';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE emergency_qr_alert ADD reason VARCHAR(500) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE emergency_qr_alert DROP COLUMN reason');
    }
}
