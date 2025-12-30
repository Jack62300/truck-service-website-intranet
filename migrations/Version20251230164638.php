<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251230164638 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE main_log (id INT AUTO_INCREMENT NOT NULL, shift_name VARCHAR(50) NOT NULL, shift_start_at DATETIME NOT NULL, shift_end_at DATETIME NOT NULL, created_at DATETIME NOT NULL, is_closed TINYINT NOT NULL, closed_at DATETIME DEFAULT NULL, created_by_id INT NOT NULL, closed_by_id INT DEFAULT NULL, INDEX IDX_E9E414CFB03A8386 (created_by_id), INDEX IDX_E9E414CFE1FA7797 (closed_by_id), INDEX idx_mainlog_shift_start (shift_start_at), INDEX idx_mainlog_is_closed (is_closed), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE main_log_entry (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, description LONGTEXT NOT NULL, is_automatic TINYINT NOT NULL, main_log_id INT NOT NULL, author_id INT NOT NULL, source_report_id INT DEFAULT NULL, INDEX IDX_2BE9D18F757BE590 (main_log_id), INDEX IDX_2BE9D18FF675F31B (author_id), INDEX IDX_2BE9D18F234C370E (source_report_id), INDEX idx_mainlogentry_created_at (created_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE main_log ADD CONSTRAINT FK_E9E414CFB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE main_log ADD CONSTRAINT FK_E9E414CFE1FA7797 FOREIGN KEY (closed_by_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE main_log_entry ADD CONSTRAINT FK_2BE9D18F757BE590 FOREIGN KEY (main_log_id) REFERENCES main_log (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE main_log_entry ADD CONSTRAINT FK_2BE9D18FF675F31B FOREIGN KEY (author_id) REFERENCES user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE main_log_entry ADD CONSTRAINT FK_2BE9D18F234C370E FOREIGN KEY (source_report_id) REFERENCES incident_report (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE main_log DROP FOREIGN KEY FK_E9E414CFB03A8386');
        $this->addSql('ALTER TABLE main_log DROP FOREIGN KEY FK_E9E414CFE1FA7797');
        $this->addSql('ALTER TABLE main_log_entry DROP FOREIGN KEY FK_2BE9D18F757BE590');
        $this->addSql('ALTER TABLE main_log_entry DROP FOREIGN KEY FK_2BE9D18FF675F31B');
        $this->addSql('ALTER TABLE main_log_entry DROP FOREIGN KEY FK_2BE9D18F234C370E');
        $this->addSql('DROP TABLE main_log');
        $this->addSql('DROP TABLE main_log_entry');
    }
}
