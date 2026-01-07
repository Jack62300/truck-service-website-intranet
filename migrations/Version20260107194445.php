<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260107194445 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE cash_initialization (id INT AUTO_INCREMENT NOT NULL, init_date DATE NOT NULL, initial_cash_amount NUMERIC(10, 2) NOT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, created_by_id INT NOT NULL, UNIQUE INDEX UNIQ_8AE750226CAC6745 (init_date), INDEX IDX_8AE75022B03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE cash_initialization ADD CONSTRAINT FK_8AE75022B03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE RESTRICT');
        $this->addSql('DROP INDEX idx_closure_period ON monthly_accounting_closures');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE cash_initialization DROP FOREIGN KEY FK_8AE75022B03A8386');
        $this->addSql('DROP TABLE cash_initialization');
        $this->addSql('CREATE INDEX idx_closure_period ON monthly_accounting_closures (year, month)');
    }
}
