<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251230175527 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE `key` (id INT AUTO_INCREMENT NOT NULL, number VARCHAR(50) NOT NULL, description VARCHAR(255) NOT NULL, is_available TINYINT NOT NULL, UNIQUE INDEX UNIQ_8A90ABA996901F54 (number), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE key_loan (id INT AUTO_INCREMENT NOT NULL, borrower_name VARCHAR(255) NOT NULL, plate_or_service VARCHAR(100) NOT NULL, loaned_at DATETIME NOT NULL, returned_at DATETIME DEFAULT NULL, alert_sent TINYINT NOT NULL, key_entity_id INT NOT NULL, agent_id INT NOT NULL, INDEX IDX_43D4D6CAFCE3E027 (key_entity_id), INDEX IDX_43D4D6CA3414710B (agent_id), INDEX idx_keyloan_loaned_at (loaned_at), INDEX idx_keyloan_returned_at (returned_at), INDEX idx_keyloan_alert_sent (alert_sent), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE setting (name VARCHAR(100) NOT NULL, value LONGTEXT NOT NULL, PRIMARY KEY (name)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE key_loan ADD CONSTRAINT FK_43D4D6CAFCE3E027 FOREIGN KEY (key_entity_id) REFERENCES `key` (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE key_loan ADD CONSTRAINT FK_43D4D6CA3414710B FOREIGN KEY (agent_id) REFERENCES user (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE key_loan DROP FOREIGN KEY FK_43D4D6CAFCE3E027');
        $this->addSql('ALTER TABLE key_loan DROP FOREIGN KEY FK_43D4D6CA3414710B');
        $this->addSql('DROP TABLE `key`');
        $this->addSql('DROP TABLE key_loan');
        $this->addSql('DROP TABLE setting');
    }
}
