<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251230201705 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE panic_alert (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, message LONGTEXT DEFAULT NULL, is_active TINYINT NOT NULL, resolved_at DATETIME DEFAULT NULL, triggered_by_id INT NOT NULL, resolved_by_id INT DEFAULT NULL, INDEX IDX_66DC307163C5923F (triggered_by_id), INDEX IDX_66DC30716713A32B (resolved_by_id), INDEX idx_panic_created_at (created_at), INDEX idx_panic_is_active (is_active), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE panic_alert ADD CONSTRAINT FK_66DC307163C5923F FOREIGN KEY (triggered_by_id) REFERENCES user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE panic_alert ADD CONSTRAINT FK_66DC30716713A32B FOREIGN KEY (resolved_by_id) REFERENCES user (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE panic_alert DROP FOREIGN KEY FK_66DC307163C5923F');
        $this->addSql('ALTER TABLE panic_alert DROP FOREIGN KEY FK_66DC30716713A32B');
        $this->addSql('DROP TABLE panic_alert');
    }
}
