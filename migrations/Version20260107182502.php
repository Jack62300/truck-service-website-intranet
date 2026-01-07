<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260107182502 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE internal_alerts (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(50) NOT NULL, priority VARCHAR(20) NOT NULL, title VARCHAR(255) NOT NULL, message LONGTEXT NOT NULL, metadata JSON DEFAULT NULL, is_read TINYINT NOT NULL, created_at DATETIME NOT NULL, read_at DATETIME DEFAULT NULL, action_url VARCHAR(255) DEFAULT NULL, target_user_id INT DEFAULT NULL, triggered_by_id INT DEFAULT NULL, INDEX IDX_587C81BC6C066AFE (target_user_id), INDEX IDX_587C81BC63C5923F (triggered_by_id), INDEX idx_alert_created (created_at), INDEX idx_alert_type (type), INDEX idx_alert_read (is_read), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE internal_alerts ADD CONSTRAINT FK_587C81BC6C066AFE FOREIGN KEY (target_user_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE internal_alerts ADD CONSTRAINT FK_587C81BC63C5923F FOREIGN KEY (triggered_by_id) REFERENCES user (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE internal_alerts DROP FOREIGN KEY FK_587C81BC6C066AFE');
        $this->addSql('ALTER TABLE internal_alerts DROP FOREIGN KEY FK_587C81BC63C5923F');
        $this->addSql('DROP TABLE internal_alerts');
    }
}
