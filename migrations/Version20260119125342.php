<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260119125342 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE bon_intervention (id INT AUTO_INCREMENT NOT NULL, reference VARCHAR(50) NOT NULL, date DATE NOT NULL, time_start TIME NOT NULL, time_end TIME DEFAULT NULL, intervention_type VARCHAR(50) NOT NULL, description LONGTEXT NOT NULL, materials_used LONGTEXT DEFAULT NULL, observations LONGTEXT DEFAULT NULL, client_signature LONGTEXT DEFAULT NULL, client_signer_name VARCHAR(255) DEFAULT NULL, agent_signature LONGTEXT NOT NULL, recipient_email VARCHAR(255) DEFAULT NULL, cc_emails LONGTEXT DEFAULT NULL, status VARCHAR(20) NOT NULL, sent_at DATETIME DEFAULT NULL, pdf_filename VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, site_id INT NOT NULL, agent_id INT NOT NULL, created_by_id INT NOT NULL, UNIQUE INDEX UNIQ_879D8FE6AEA34913 (reference), INDEX IDX_879D8FE6F6BD1646 (site_id), INDEX IDX_879D8FE63414710B (agent_id), INDEX IDX_879D8FE6B03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE client (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, type VARCHAR(50) NOT NULL, contact_name VARCHAR(255) DEFAULT NULL, contact_email VARCHAR(255) DEFAULT NULL, contact_phone VARCHAR(50) DEFAULT NULL, address LONGTEXT DEFAULT NULL, notes LONGTEXT DEFAULT NULL, is_active TINYINT DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX idx_client_type (type), INDEX idx_client_active (is_active), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE site (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, address LONGTEXT DEFAULT NULL, city VARCHAR(100) DEFAULT NULL, postal_code VARCHAR(10) DEFAULT NULL, contact_name VARCHAR(255) DEFAULT NULL, contact_email VARCHAR(255) DEFAULT NULL, contact_phone VARCHAR(50) DEFAULT NULL, notes LONGTEXT DEFAULT NULL, is_active TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, client_id INT NOT NULL, INDEX IDX_694309E419EB6921 (client_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE bon_intervention ADD CONSTRAINT FK_879D8FE6F6BD1646 FOREIGN KEY (site_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE bon_intervention ADD CONSTRAINT FK_879D8FE63414710B FOREIGN KEY (agent_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE bon_intervention ADD CONSTRAINT FK_879D8FE6B03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE site ADD CONSTRAINT FK_694309E419EB6921 FOREIGN KEY (client_id) REFERENCES client (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE bon_intervention DROP FOREIGN KEY FK_879D8FE6F6BD1646');
        $this->addSql('ALTER TABLE bon_intervention DROP FOREIGN KEY FK_879D8FE63414710B');
        $this->addSql('ALTER TABLE bon_intervention DROP FOREIGN KEY FK_879D8FE6B03A8386');
        $this->addSql('ALTER TABLE site DROP FOREIGN KEY FK_694309E419EB6921');
        $this->addSql('DROP TABLE bon_intervention');
        $this->addSql('DROP TABLE client');
        $this->addSql('DROP TABLE site');
    }
}
