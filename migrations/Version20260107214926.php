<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260107214926 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE cash_closures (id INT AUTO_INCREMENT NOT NULL, closure_date DATETIME NOT NULL, total_cash NUMERIC(10, 2) NOT NULL, total_book NUMERIC(10, 2) NOT NULL, difference NUMERIC(10, 2) NOT NULL, total_recettes NUMERIC(10, 2) NOT NULL, total_depenses NUMERIC(10, 2) NOT NULL, entries_count INT NOT NULL, coins001 INT NOT NULL, coins002 INT NOT NULL, coins005 INT NOT NULL, coins010 INT NOT NULL, coins020 INT NOT NULL, coins050 INT NOT NULL, coins100 INT NOT NULL, coins200 INT NOT NULL, bills005 INT NOT NULL, bills010 INT NOT NULL, bills020 INT NOT NULL, bills050 INT NOT NULL, bills100 INT NOT NULL, bills200 INT NOT NULL, bills500 INT NOT NULL, pdf_path VARCHAR(255) DEFAULT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, closed_by_id INT NOT NULL, INDEX IDX_8811DB09E1FA7797 (closed_by_id), INDEX idx_closure_date (closure_date), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE cash_closures ADD CONSTRAINT FK_8811DB09E1FA7797 FOREIGN KEY (closed_by_id) REFERENCES user (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE cash_closures DROP FOREIGN KEY FK_8811DB09E1FA7797');
        $this->addSql('DROP TABLE cash_closures');
    }
}
