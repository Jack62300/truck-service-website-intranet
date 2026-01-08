<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260108020708 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE notification_push (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, message LONGTEXT NOT NULL, created_at DATETIME NOT NULL, expires_at DATETIME DEFAULT NULL, is_active TINYINT NOT NULL, target_user_id INT DEFAULT NULL, created_by_id INT NOT NULL, INDEX IDX_E7065D5E6C066AFE (target_user_id), INDEX IDX_E7065D5EB03A8386 (created_by_id), INDEX idx_notification_created_at (created_at), INDEX idx_notification_type (type), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE notification_push_read (id INT AUTO_INCREMENT NOT NULL, read_at DATETIME NOT NULL, notification_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_6E848E30EF1A9D84 (notification_id), INDEX IDX_6E848E30A76ED395 (user_id), INDEX idx_read_at (read_at), UNIQUE INDEX unique_notification_user (notification_id, user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE notification_push ADD CONSTRAINT FK_E7065D5E6C066AFE FOREIGN KEY (target_user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE notification_push ADD CONSTRAINT FK_E7065D5EB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE notification_push_read ADD CONSTRAINT FK_6E848E30EF1A9D84 FOREIGN KEY (notification_id) REFERENCES notification_push (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE notification_push_read ADD CONSTRAINT FK_6E848E30A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE notification_push DROP FOREIGN KEY FK_E7065D5E6C066AFE');
        $this->addSql('ALTER TABLE notification_push DROP FOREIGN KEY FK_E7065D5EB03A8386');
        $this->addSql('ALTER TABLE notification_push_read DROP FOREIGN KEY FK_6E848E30EF1A9D84');
        $this->addSql('ALTER TABLE notification_push_read DROP FOREIGN KEY FK_6E848E30A76ED395');
        $this->addSql('DROP TABLE notification_push');
        $this->addSql('DROP TABLE notification_push_read');
    }
}
