<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260110113346 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE checkpoint (id INT AUTO_INCREMENT NOT NULL, identifier VARCHAR(100) NOT NULL, label VARCHAR(255) NOT NULL, type VARCHAR(20) NOT NULL, instructions LONGTEXT DEFAULT NULL, qr_token VARCHAR(500) DEFAULT NULL, qr_generated_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, created_by_id INT DEFAULT NULL, INDEX IDX_F00F7BEB03A8386 (created_by_id), INDEX idx_checkpoint_identifier (identifier), INDEX idx_checkpoint_type (type), INDEX idx_checkpoint_created_at (created_at), UNIQUE INDEX unique_checkpoint_identifier (identifier), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE checkpoint_scan (id INT AUTO_INCREMENT NOT NULL, scanned_at DATETIME NOT NULL, latitude NUMERIC(10, 7) DEFAULT NULL, longitude NUMERIC(10, 7) DEFAULT NULL, accuracy INT DEFAULT NULL, is_valid TINYINT NOT NULL, error_message LONGTEXT DEFAULT NULL, round_execution_id INT NOT NULL, checkpoint_id INT NOT NULL, route_checkpoint_id INT DEFAULT NULL, INDEX IDX_AA484711A1A57C2F (route_checkpoint_id), INDEX idx_checkpoint_scan_execution (round_execution_id), INDEX idx_checkpoint_scan_checkpoint (checkpoint_id), INDEX idx_checkpoint_scan_scanned_at (scanned_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE missed_round_alert (id INT AUTO_INCREMENT NOT NULL, missed_date DATE NOT NULL, scheduled_time TIME NOT NULL, alert_sent_at DATETIME NOT NULL, notification_sent TINYINT DEFAULT 0 NOT NULL, email_sent TINYINT DEFAULT 0 NOT NULL, resolved_at DATETIME DEFAULT NULL, notes LONGTEXT DEFAULT NULL, scheduled_round_id INT NOT NULL, resolved_by_id INT DEFAULT NULL, INDEX IDX_A275DB3E6713A32B (resolved_by_id), INDEX idx_missed_round_date (missed_date), INDEX idx_missed_round_scheduled (scheduled_round_id), INDEX idx_missed_round_resolved (resolved_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE patrol_route (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, is_active TINYINT DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, created_by_id INT DEFAULT NULL, updated_by_id INT DEFAULT NULL, INDEX IDX_93D13912B03A8386 (created_by_id), INDEX IDX_93D13912896DBBDE (updated_by_id), INDEX idx_patrol_route_is_active (is_active), INDEX idx_patrol_route_created_at (created_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE round_execution (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, started_at DATETIME NOT NULL, completed_at DATETIME DEFAULT NULL, signature_data LONGTEXT DEFAULT NULL, photo_filename VARCHAR(255) DEFAULT NULL, notes LONGTEXT DEFAULT NULL, scheduled_round_id INT DEFAULT NULL, route_id INT NOT NULL, agent_id INT NOT NULL, INDEX idx_round_execution_status (status), INDEX idx_round_execution_agent (agent_id), INDEX idx_round_execution_started (started_at), INDEX idx_round_execution_route (route_id), INDEX idx_round_execution_scheduled (scheduled_round_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE route_checkpoint (id INT AUTO_INCREMENT NOT NULL, sequence_order INT NOT NULL, created_at DATETIME NOT NULL, route_id INT NOT NULL, checkpoint_id INT NOT NULL, INDEX IDX_1773D59F27C615F (checkpoint_id), INDEX idx_route_checkpoint_route (route_id), INDEX idx_route_checkpoint_order (route_id, sequence_order), UNIQUE INDEX unique_route_checkpoint (route_id, checkpoint_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE scheduled_round (id INT AUTO_INCREMENT NOT NULL, scheduled_time TIME NOT NULL, tolerance_minutes INT DEFAULT 60 NOT NULL, is_active TINYINT DEFAULT 1 NOT NULL, recurring_pattern VARCHAR(100) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, route_id INT NOT NULL, created_by_id INT DEFAULT NULL, INDEX IDX_8793B31FB03A8386 (created_by_id), INDEX idx_scheduled_round_time (scheduled_time), INDEX idx_scheduled_round_active (is_active), INDEX idx_scheduled_round_route (route_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE scheduled_round_user (scheduled_round_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_B6564F50D7D51E7F (scheduled_round_id), INDEX IDX_B6564F50A76ED395 (user_id), PRIMARY KEY (scheduled_round_id, user_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE checkpoint ADD CONSTRAINT FK_F00F7BEB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE checkpoint_scan ADD CONSTRAINT FK_AA48471183FE1699 FOREIGN KEY (round_execution_id) REFERENCES round_execution (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE checkpoint_scan ADD CONSTRAINT FK_AA484711F27C615F FOREIGN KEY (checkpoint_id) REFERENCES checkpoint (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE checkpoint_scan ADD CONSTRAINT FK_AA484711A1A57C2F FOREIGN KEY (route_checkpoint_id) REFERENCES route_checkpoint (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE missed_round_alert ADD CONSTRAINT FK_A275DB3ED7D51E7F FOREIGN KEY (scheduled_round_id) REFERENCES scheduled_round (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE missed_round_alert ADD CONSTRAINT FK_A275DB3E6713A32B FOREIGN KEY (resolved_by_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE patrol_route ADD CONSTRAINT FK_93D13912B03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE patrol_route ADD CONSTRAINT FK_93D13912896DBBDE FOREIGN KEY (updated_by_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE round_execution ADD CONSTRAINT FK_8943D86FD7D51E7F FOREIGN KEY (scheduled_round_id) REFERENCES scheduled_round (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE round_execution ADD CONSTRAINT FK_8943D86F34ECB4E6 FOREIGN KEY (route_id) REFERENCES patrol_route (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE round_execution ADD CONSTRAINT FK_8943D86F3414710B FOREIGN KEY (agent_id) REFERENCES user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE route_checkpoint ADD CONSTRAINT FK_1773D5934ECB4E6 FOREIGN KEY (route_id) REFERENCES patrol_route (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE route_checkpoint ADD CONSTRAINT FK_1773D59F27C615F FOREIGN KEY (checkpoint_id) REFERENCES checkpoint (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE scheduled_round ADD CONSTRAINT FK_8793B31F34ECB4E6 FOREIGN KEY (route_id) REFERENCES patrol_route (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE scheduled_round ADD CONSTRAINT FK_8793B31FB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE scheduled_round_user ADD CONSTRAINT FK_B6564F50D7D51E7F FOREIGN KEY (scheduled_round_id) REFERENCES scheduled_round (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE scheduled_round_user ADD CONSTRAINT FK_B6564F50A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE checkpoint DROP FOREIGN KEY FK_F00F7BEB03A8386');
        $this->addSql('ALTER TABLE checkpoint_scan DROP FOREIGN KEY FK_AA48471183FE1699');
        $this->addSql('ALTER TABLE checkpoint_scan DROP FOREIGN KEY FK_AA484711F27C615F');
        $this->addSql('ALTER TABLE checkpoint_scan DROP FOREIGN KEY FK_AA484711A1A57C2F');
        $this->addSql('ALTER TABLE missed_round_alert DROP FOREIGN KEY FK_A275DB3ED7D51E7F');
        $this->addSql('ALTER TABLE missed_round_alert DROP FOREIGN KEY FK_A275DB3E6713A32B');
        $this->addSql('ALTER TABLE patrol_route DROP FOREIGN KEY FK_93D13912B03A8386');
        $this->addSql('ALTER TABLE patrol_route DROP FOREIGN KEY FK_93D13912896DBBDE');
        $this->addSql('ALTER TABLE round_execution DROP FOREIGN KEY FK_8943D86FD7D51E7F');
        $this->addSql('ALTER TABLE round_execution DROP FOREIGN KEY FK_8943D86F34ECB4E6');
        $this->addSql('ALTER TABLE round_execution DROP FOREIGN KEY FK_8943D86F3414710B');
        $this->addSql('ALTER TABLE route_checkpoint DROP FOREIGN KEY FK_1773D5934ECB4E6');
        $this->addSql('ALTER TABLE route_checkpoint DROP FOREIGN KEY FK_1773D59F27C615F');
        $this->addSql('ALTER TABLE scheduled_round DROP FOREIGN KEY FK_8793B31F34ECB4E6');
        $this->addSql('ALTER TABLE scheduled_round DROP FOREIGN KEY FK_8793B31FB03A8386');
        $this->addSql('ALTER TABLE scheduled_round_user DROP FOREIGN KEY FK_B6564F50D7D51E7F');
        $this->addSql('ALTER TABLE scheduled_round_user DROP FOREIGN KEY FK_B6564F50A76ED395');
        $this->addSql('DROP TABLE checkpoint');
        $this->addSql('DROP TABLE checkpoint_scan');
        $this->addSql('DROP TABLE missed_round_alert');
        $this->addSql('DROP TABLE patrol_route');
        $this->addSql('DROP TABLE round_execution');
        $this->addSql('DROP TABLE route_checkpoint');
        $this->addSql('DROP TABLE scheduled_round');
        $this->addSql('DROP TABLE scheduled_round_user');
    }
}
