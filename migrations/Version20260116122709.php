<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260116122709 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE bike_control (id INT AUTO_INCREMENT NOT NULL, shift VARCHAR(10) NOT NULL, controlled_at DATETIME NOT NULL, control_date DATE NOT NULL, bike_number INT NOT NULL, status VARCHAR(20) NOT NULL, issues JSON DEFAULT NULL, notes LONGTEXT DEFAULT NULL, session_id VARCHAR(36) NOT NULL, controlled_by_id INT NOT NULL, INDEX IDX_5767B576DBB1782C (controlled_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE bike_control ADD CONSTRAINT FK_5767B576DBB1782C FOREIGN KEY (controlled_by_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE bike_control DROP FOREIGN KEY FK_5767B576DBB1782C');
        $this->addSql('DROP TABLE bike_control');
    }
}
