<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260107190505 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création du système de caisse et comptabilité : cash_registers, accounting_entries, monthly_accounting_closures';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE accounting_entries (id INT AUTO_INCREMENT NOT NULL, entry_number INT NOT NULL, entry_date DATE NOT NULL, label VARCHAR(255) NOT NULL, amount NUMERIC(10, 2) NOT NULL, type VARCHAR(20) NOT NULL, payment_method VARCHAR(50) NOT NULL, category VARCHAR(100) DEFAULT NULL, notes LONGTEXT DEFAULT NULL, is_cancelled TINYINT NOT NULL, cancelled_at DATETIME DEFAULT NULL, cancellation_reason LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, cancelled_by_id INT DEFAULT NULL, created_by_id INT NOT NULL, updated_by_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_14704EF2A9A103EA (entry_number), INDEX IDX_14704EF2187B2D12 (cancelled_by_id), INDEX IDX_14704EF2B03A8386 (created_by_id), INDEX IDX_14704EF2896DBBDE (updated_by_id), INDEX idx_accounting_entry_date (entry_date), INDEX idx_accounting_entry_number (entry_number), INDEX idx_accounting_entry_type (type), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE cash_registers (id INT AUTO_INCREMENT NOT NULL, date DATE NOT NULL, coins001 INT NOT NULL, coins002 INT NOT NULL, coins005 INT NOT NULL, coins010 INT NOT NULL, coins020 INT NOT NULL, coins050 INT NOT NULL, coins100 INT NOT NULL, coins200 INT NOT NULL, bills005 INT NOT NULL, bills010 INT NOT NULL, bills020 INT NOT NULL, bills050 INT NOT NULL, bills100 INT NOT NULL, bills200 INT NOT NULL, bills500 INT NOT NULL, total_cash NUMERIC(10, 2) NOT NULL, total_book NUMERIC(10, 2) NOT NULL, difference NUMERIC(10, 2) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, notes LONGTEXT DEFAULT NULL, counted_by_id INT NOT NULL, UNIQUE INDEX UNIQ_E43CDFCAAA9E377A (date), INDEX IDX_E43CDFCA7D70F0D2 (counted_by_id), INDEX idx_cash_register_date (date), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE monthly_accounting_closures (id INT AUTO_INCREMENT NOT NULL, year INT NOT NULL, month INT NOT NULL, period_start DATE NOT NULL, period_end DATE NOT NULL, total_recettes NUMERIC(10, 2) NOT NULL, total_depenses NUMERIC(10, 2) NOT NULL, balance NUMERIC(10, 2) NOT NULL, entry_count INT NOT NULL, cancelled_entry_count INT NOT NULL, is_closed TINYINT NOT NULL, closed_at DATETIME DEFAULT NULL, closure_notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, closed_by_id INT DEFAULT NULL, INDEX IDX_9ED150FFE1FA7797 (closed_by_id), INDEX idx_closure_period (year, month), UNIQUE INDEX unique_year_month (year, month), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE accounting_entries ADD CONSTRAINT FK_14704EF2187B2D12 FOREIGN KEY (cancelled_by_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE accounting_entries ADD CONSTRAINT FK_14704EF2B03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE accounting_entries ADD CONSTRAINT FK_14704EF2896DBBDE FOREIGN KEY (updated_by_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE cash_registers ADD CONSTRAINT FK_E43CDFCA7D70F0D2 FOREIGN KEY (counted_by_id) REFERENCES user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE monthly_accounting_closures ADD CONSTRAINT FK_9ED150FFE1FA7797 FOREIGN KEY (closed_by_id) REFERENCES user (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE accounting_entries DROP FOREIGN KEY FK_14704EF2187B2D12');
        $this->addSql('ALTER TABLE accounting_entries DROP FOREIGN KEY FK_14704EF2B03A8386');
        $this->addSql('ALTER TABLE accounting_entries DROP FOREIGN KEY FK_14704EF2896DBBDE');
        $this->addSql('ALTER TABLE cash_registers DROP FOREIGN KEY FK_E43CDFCA7D70F0D2');
        $this->addSql('ALTER TABLE monthly_accounting_closures DROP FOREIGN KEY FK_9ED150FFE1FA7797');
        $this->addSql('DROP TABLE accounting_entries');
        $this->addSql('DROP TABLE cash_registers');
        $this->addSql('DROP TABLE monthly_accounting_closures');
    }
}
