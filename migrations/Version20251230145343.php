<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251230145343 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE incident_photo (id INT AUTO_INCREMENT NOT NULL, filename VARCHAR(255) NOT NULL, original_name VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, report_id INT NOT NULL, INDEX IDX_4F8326724BD2A4C0 (report_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE incident_report (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, title VARCHAR(255) NOT NULL, occurred_at DATETIME NOT NULL, location VARCHAR(255) DEFAULT NULL, description LONGTEXT NOT NULL, actions_taken LONGTEXT DEFAULT NULL, damages LONGTEXT DEFAULT NULL, injuries LONGTEXT DEFAULT NULL, vehicle_ref VARCHAR(100) DEFAULT NULL, severity VARCHAR(50) DEFAULT NULL, is_finalized TINYINT NOT NULL, created_at DATETIME NOT NULL, author_id INT NOT NULL, INDEX IDX_6913CB60F675F31B (author_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE incident_report_agents (incident_report_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_FD52BBA482264122 (incident_report_id), INDEX IDX_FD52BBA4A76ED395 (user_id), PRIMARY KEY (incident_report_id, user_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE incident_photo ADD CONSTRAINT FK_4F8326724BD2A4C0 FOREIGN KEY (report_id) REFERENCES incident_report (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE incident_report ADD CONSTRAINT FK_6913CB60F675F31B FOREIGN KEY (author_id) REFERENCES user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE incident_report_agents ADD CONSTRAINT FK_FD52BBA482264122 FOREIGN KEY (incident_report_id) REFERENCES incident_report (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE incident_report_agents ADD CONSTRAINT FK_FD52BBA4A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE incident_photo DROP FOREIGN KEY FK_4F8326724BD2A4C0');
        $this->addSql('ALTER TABLE incident_report DROP FOREIGN KEY FK_6913CB60F675F31B');
        $this->addSql('ALTER TABLE incident_report_agents DROP FOREIGN KEY FK_FD52BBA482264122');
        $this->addSql('ALTER TABLE incident_report_agents DROP FOREIGN KEY FK_FD52BBA4A76ED395');
        $this->addSql('DROP TABLE incident_photo');
        $this->addSql('DROP TABLE incident_report');
        $this->addSql('DROP TABLE incident_report_agents');
    }
}
