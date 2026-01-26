<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260126125514 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create emergency_qr_code and emergency_qr_alert tables for truck driver emergency system';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE emergency_qr_alert (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, latitude NUMERIC(10, 7) DEFAULT NULL, longitude NUMERIC(10, 7) DEFAULT NULL, accuracy INT DEFAULT NULL, is_active TINYINT NOT NULL, resolved_at DATETIME DEFAULT NULL, user_agent VARCHAR(500) DEFAULT NULL, qr_code_id INT NOT NULL, resolved_by_id INT DEFAULT NULL, INDEX IDX_8A97D1C612E4AD80 (qr_code_id), INDEX IDX_8A97D1C66713A32B (resolved_by_id), INDEX idx_emergency_alert_created (created_at), INDEX idx_emergency_alert_active (is_active), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE emergency_qr_code (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, token VARCHAR(500) DEFAULT NULL, description LONGTEXT DEFAULT NULL, is_active TINYINT NOT NULL, created_at DATETIME NOT NULL, last_alert_at DATETIME DEFAULT NULL, created_by_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_CFF5981D5F37A13B (token), INDEX IDX_CFF5981DB03A8386 (created_by_id), INDEX idx_emergency_qr_token (token), INDEX idx_emergency_qr_active (is_active), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE emergency_qr_alert ADD CONSTRAINT FK_8A97D1C612E4AD80 FOREIGN KEY (qr_code_id) REFERENCES emergency_qr_code (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE emergency_qr_alert ADD CONSTRAINT FK_8A97D1C66713A32B FOREIGN KEY (resolved_by_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE emergency_qr_code ADD CONSTRAINT FK_CFF5981DB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE emergency_qr_alert DROP FOREIGN KEY FK_8A97D1C612E4AD80');
        $this->addSql('ALTER TABLE emergency_qr_alert DROP FOREIGN KEY FK_8A97D1C66713A32B');
        $this->addSql('ALTER TABLE emergency_qr_code DROP FOREIGN KEY FK_CFF5981DB03A8386');
        $this->addSql('DROP TABLE emergency_qr_alert');
        $this->addSql('DROP TABLE emergency_qr_code');
    }
}
