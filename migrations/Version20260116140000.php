<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Create nicolin_count table for container counting system
 */
final class Version20260116140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create nicolin_count table for container counting system';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE nicolin_count (id INT AUTO_INCREMENT NOT NULL, count_date DATE NOT NULL, week INT NOT NULL, year INT NOT NULL, count_p1 INT DEFAULT 0 NOT NULL, count_p2 INT DEFAULT 0 NOT NULL, count_log INT DEFAULT 0 NOT NULL, count_wash_station INT DEFAULT 0 NOT NULL, total_internal INT DEFAULT 0 NOT NULL, total_nicolin INT DEFAULT NULL, difference INT DEFAULT NULL, status VARCHAR(20) NOT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, validated_at DATETIME DEFAULT NULL, completed_at DATETIME DEFAULT NULL, pdf_path VARCHAR(255) DEFAULT NULL, created_by_id INT NOT NULL, validated_by_id INT DEFAULT NULL, completed_by_id INT DEFAULT NULL, INDEX IDX_B7199EF4B03A8386 (created_by_id), INDEX IDX_B7199EF4C69DE5E5 (validated_by_id), INDEX IDX_B7199EF485ECDE76 (completed_by_id), INDEX idx_nicolin_year_week (year, week), INDEX idx_nicolin_status (status), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE nicolin_count ADD CONSTRAINT FK_B7199EF4B03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE nicolin_count ADD CONSTRAINT FK_B7199EF4C69DE5E5 FOREIGN KEY (validated_by_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE nicolin_count ADD CONSTRAINT FK_B7199EF485ECDE76 FOREIGN KEY (completed_by_id) REFERENCES user (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE nicolin_count DROP FOREIGN KEY FK_B7199EF4B03A8386');
        $this->addSql('ALTER TABLE nicolin_count DROP FOREIGN KEY FK_B7199EF4C69DE5E5');
        $this->addSql('ALTER TABLE nicolin_count DROP FOREIGN KEY FK_B7199EF485ECDE76');
        $this->addSql('DROP TABLE nicolin_count');
    }
}
