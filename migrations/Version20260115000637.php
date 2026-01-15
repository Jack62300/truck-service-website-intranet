<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260115000637 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE truck_blockages (id INT AUTO_INCREMENT NOT NULL, truck_plate VARCHAR(20) NOT NULL, reason LONGTEXT NOT NULL, is_closed TINYINT NOT NULL, closed_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, closed_by_id INT DEFAULT NULL, created_by_id INT NOT NULL, INDEX IDX_64269FC3E1FA7797 (closed_by_id), INDEX IDX_64269FC3B03A8386 (created_by_id), INDEX idx_truck_blockage_plate (truck_plate), INDEX idx_truck_blockage_closed (is_closed), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE truck_blockages ADD CONSTRAINT FK_64269FC3E1FA7797 FOREIGN KEY (closed_by_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE truck_blockages ADD CONSTRAINT FK_64269FC3B03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE truck_blockages DROP FOREIGN KEY FK_64269FC3E1FA7797');
        $this->addSql('ALTER TABLE truck_blockages DROP FOREIGN KEY FK_64269FC3B03A8386');
        $this->addSql('DROP TABLE truck_blockages');
    }
}
