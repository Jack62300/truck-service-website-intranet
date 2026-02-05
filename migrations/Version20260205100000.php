<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260205100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add closedAt and closedBy fields to bike_control table for session closure feature';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE bike_control ADD closed_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE bike_control ADD closed_by_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE bike_control ADD CONSTRAINT FK_BIKE_CONTROL_CLOSED_BY FOREIGN KEY (closed_by_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_BIKE_CONTROL_CLOSED_BY ON bike_control (closed_by_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE bike_control DROP FOREIGN KEY FK_BIKE_CONTROL_CLOSED_BY');
        $this->addSql('DROP INDEX IDX_BIKE_CONTROL_CLOSED_BY ON bike_control');
        $this->addSql('ALTER TABLE bike_control DROP closed_at');
        $this->addSql('ALTER TABLE bike_control DROP closed_by_id');
    }
}
