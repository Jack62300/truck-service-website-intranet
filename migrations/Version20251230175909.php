<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251230175909 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `key` ADD current_loan_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE `key` ADD CONSTRAINT FK_8A90ABA9647E030A FOREIGN KEY (current_loan_id) REFERENCES key_loan (id) ON DELETE SET NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8A90ABA9647E030A ON `key` (current_loan_id)');
        $this->addSql('DROP INDEX idx_keyloan_loaned_at ON key_loan');
        $this->addSql('DROP INDEX idx_keyloan_returned_at ON key_loan');
        $this->addSql('DROP INDEX idx_keyloan_alert_sent ON key_loan');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `key` DROP FOREIGN KEY FK_8A90ABA9647E030A');
        $this->addSql('DROP INDEX UNIQ_8A90ABA9647E030A ON `key`');
        $this->addSql('ALTER TABLE `key` DROP current_loan_id');
        $this->addSql('CREATE INDEX idx_keyloan_loaned_at ON key_loan (loaned_at)');
        $this->addSql('CREATE INDEX idx_keyloan_returned_at ON key_loan (returned_at)');
        $this->addSql('CREATE INDEX idx_keyloan_alert_sent ON key_loan (alert_sent)');
    }
}
