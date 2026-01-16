<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260116020655 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE driver_ban (id INT AUTO_INCREMENT NOT NULL, plate VARCHAR(20) NOT NULL, company VARCHAR(255) NOT NULL, photo_filename VARCHAR(255) DEFAULT NULL, last_name VARCHAR(100) NOT NULL, first_name VARCHAR(100) NOT NULL, duration INT DEFAULT NULL, duration_unit VARCHAR(10) DEFAULT NULL, reason LONGTEXT NOT NULL, status VARCHAR(20) NOT NULL, expires_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, validated_at DATETIME DEFAULT NULL, rejection_reason LONGTEXT DEFAULT NULL, updated_at DATETIME DEFAULT NULL, created_by_id INT NOT NULL, validated_by_id INT DEFAULT NULL, INDEX IDX_703542EBB03A8386 (created_by_id), INDEX IDX_703542EBC69DE5E5 (validated_by_id), INDEX idx_driver_ban_plate (plate), INDEX idx_driver_ban_status (status), INDEX idx_driver_ban_expires (expires_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE driver_ban ADD CONSTRAINT FK_703542EBB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE driver_ban ADD CONSTRAINT FK_703542EBC69DE5E5 FOREIGN KEY (validated_by_id) REFERENCES user (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE driver_ban DROP FOREIGN KEY FK_703542EBB03A8386');
        $this->addSql('ALTER TABLE driver_ban DROP FOREIGN KEY FK_703542EBC69DE5E5');
        $this->addSql('DROP TABLE driver_ban');
    }
}
