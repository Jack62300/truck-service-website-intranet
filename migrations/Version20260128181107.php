<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260128181107 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE blockage_types (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, is_active TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE sent_email (id INT AUTO_INCREMENT NOT NULL, subject VARCHAR(255) NOT NULL, content LONGTEXT NOT NULL, recipients JSON NOT NULL, attachments JSON DEFAULT NULL, template VARCHAR(50) NOT NULL, status VARCHAR(20) NOT NULL, error_message LONGTEXT DEFAULT NULL, sent_at DATETIME NOT NULL, recipient_count INT NOT NULL, success_count INT NOT NULL, fail_count INT NOT NULL, sent_by_id INT NOT NULL, INDEX IDX_E92EE5FCA45BB98C (sent_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE sent_email ADD CONSTRAINT FK_E92EE5FCA45BB98C FOREIGN KEY (sent_by_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE parking_rate CHANGE created_at created_at DATETIME NOT NULL, CHANGE updated_at updated_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE push_subscription DROP INDEX idx_push_endpoint, ADD INDEX idx_push_endpoint (endpoint)');
        $this->addSql('ALTER TABLE push_subscription CHANGE is_active is_active TINYINT NOT NULL, CHANGE created_at created_at DATETIME NOT NULL, CHANGE last_used_at last_used_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE push_subscription RENAME INDEX idx_a3c664d3a76ed395 TO IDX_562830F3A76ED395');
        $this->addSql('ALTER TABLE quick_access_button CHANGE created_at created_at DATETIME NOT NULL, CHANGE updated_at updated_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE truck_blockages ADD blockage_type_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE truck_blockages ADD CONSTRAINT FK_64269FC35926A62 FOREIGN KEY (blockage_type_id) REFERENCES blockage_types (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_64269FC35926A62 ON truck_blockages (blockage_type_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE sent_email DROP FOREIGN KEY FK_E92EE5FCA45BB98C');
        $this->addSql('DROP TABLE blockage_types');
        $this->addSql('DROP TABLE sent_email');
        $this->addSql('ALTER TABLE parking_rate CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE updated_at updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE push_subscription DROP INDEX idx_push_endpoint, ADD INDEX idx_push_endpoint (endpoint(255))');
        $this->addSql('ALTER TABLE push_subscription CHANGE is_active is_active TINYINT DEFAULT 1 NOT NULL, CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE last_used_at last_used_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE push_subscription RENAME INDEX idx_562830f3a76ed395 TO IDX_A3C664D3A76ED395');
        $this->addSql('ALTER TABLE quick_access_button CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE updated_at updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE truck_blockages DROP FOREIGN KEY FK_64269FC35926A62');
        $this->addSql('DROP INDEX IDX_64269FC35926A62 ON truck_blockages');
        $this->addSql('ALTER TABLE truck_blockages DROP blockage_type_id');
    }
}
