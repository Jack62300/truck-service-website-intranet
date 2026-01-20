<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260119220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add sector and client_id to checkpoint for security/exploitation separation';
    }

    public function up(Schema $schema): void
    {
        // Add sector column with default value 'exploitation'
        $this->addSql('ALTER TABLE checkpoint ADD sector VARCHAR(50) NOT NULL DEFAULT \'exploitation\'');

        // Add client_id column (nullable, for security sector only)
        $this->addSql('ALTER TABLE checkpoint ADD client_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE checkpoint ADD CONSTRAINT FK_F00F7BE19395C3F3 FOREIGN KEY (client_id) REFERENCES client (id)');
        $this->addSql('CREATE INDEX IDX_checkpoint_client ON checkpoint (client_id)');
        $this->addSql('CREATE INDEX idx_checkpoint_sector ON checkpoint (sector)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE checkpoint DROP FOREIGN KEY FK_F00F7BE19395C3F3');
        $this->addSql('DROP INDEX IDX_checkpoint_client ON checkpoint');
        $this->addSql('DROP INDEX idx_checkpoint_sector ON checkpoint');
        $this->addSql('ALTER TABLE checkpoint DROP sector');
        $this->addSql('ALTER TABLE checkpoint DROP client_id');
    }
}
