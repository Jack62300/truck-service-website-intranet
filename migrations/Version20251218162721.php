<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251218162721 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE shift_override (id INT AUTO_INCREMENT NOT NULL, date DATE NOT NULL, shift VARCHAR(10) NOT NULL, delay_hours INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE task (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(180) NOT NULL, scheduled_at DATETIME NOT NULL, started_at DATETIME DEFAULT NULL, ended_at DATETIME DEFAULT NULL, agent1 VARCHAR(180) NOT NULL, agent2 VARCHAR(180) DEFAULT NULL, agent3 VARCHAR(180) DEFAULT NULL, shift VARCHAR(10) NOT NULL, technical_summary VARCHAR(50) NOT NULL, control_status VARCHAR(50) NOT NULL, pointeuse_status VARCHAR(50) NOT NULL, locked TINYINT DEFAULT 0 NOT NULL, notes LONGTEXT DEFAULT NULL, notif60_sent TINYINT DEFAULT 0 NOT NULL, notif30_sent TINYINT DEFAULT 0 NOT NULL, notif5_sent TINYINT DEFAULT 0 NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE shift_override');
        $this->addSql('DROP TABLE task');
    }
}
