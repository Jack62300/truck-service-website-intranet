<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260128181107 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // Only add the column and FK since blockage_types table already exists
        $this->addSql('ALTER TABLE truck_blockages ADD blockage_type_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE truck_blockages ADD CONSTRAINT FK_64269FC35926A62 FOREIGN KEY (blockage_type_id) REFERENCES blockage_types (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_64269FC35926A62 ON truck_blockages (blockage_type_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE truck_blockages DROP FOREIGN KEY FK_64269FC35926A62');
        $this->addSql('DROP INDEX IDX_64269FC35926A62 ON truck_blockages');
        $this->addSql('ALTER TABLE truck_blockages DROP blockage_type_id');
        $this->addSql('DROP TABLE blockage_types');
    }
}
