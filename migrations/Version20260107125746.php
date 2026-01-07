<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260107125746 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE consumable_logs (id INT AUTO_INCREMENT NOT NULL, action VARCHAR(50) NOT NULL, quantity NUMERIC(10, 2) NOT NULL, stock_before NUMERIC(10, 2) NOT NULL, stock_after NUMERIC(10, 2) NOT NULL, note LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, consumable_id INT NOT NULL, author_id INT NOT NULL, INDEX IDX_F405283AA94ADB61 (consumable_id), INDEX IDX_F405283AF675F31B (author_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE consumables (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, type VARCHAR(50) NOT NULL, unit VARCHAR(20) DEFAULT NULL, current_stock NUMERIC(10, 2) NOT NULL, initial_stock NUMERIC(10, 2) DEFAULT NULL, alert_threshold NUMERIC(10, 2) DEFAULT NULL, location VARCHAR(255) DEFAULT NULL, description LONGTEXT DEFAULT NULL, is_active TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE consumable_logs ADD CONSTRAINT FK_F405283AA94ADB61 FOREIGN KEY (consumable_id) REFERENCES consumables (id)');
        $this->addSql('ALTER TABLE consumable_logs ADD CONSTRAINT FK_F405283AF675F31B FOREIGN KEY (author_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE action_log CHANGE created_at created_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE action_log RENAME INDEX idx_a6fee61ea76ed395 TO idx_user_id');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE consumable_logs DROP FOREIGN KEY FK_F405283AA94ADB61');
        $this->addSql('ALTER TABLE consumable_logs DROP FOREIGN KEY FK_F405283AF675F31B');
        $this->addSql('DROP TABLE consumable_logs');
        $this->addSql('DROP TABLE consumables');
        $this->addSql('ALTER TABLE action_log CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE action_log RENAME INDEX idx_user_id TO IDX_A6FEE61EA76ED395');
    }
}
