<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251223150849 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE task_run (id INT AUTO_INCREMENT NOT NULL, business_date DATE NOT NULL, shift VARCHAR(10) NOT NULL, scheduled_at DATETIME NOT NULL, started_at DATETIME DEFAULT NULL, ended_at DATETIME DEFAULT NULL, technical_summary VARCHAR(50) NOT NULL, control_status VARCHAR(50) DEFAULT NULL, pointeuse_status VARCHAR(50) DEFAULT NULL, agent1 VARCHAR(255) DEFAULT NULL, agent2 VARCHAR(255) DEFAULT NULL, agent3 VARCHAR(255) DEFAULT NULL, start_reason LONGTEXT DEFAULT NULL, notes LONGTEXT DEFAULT NULL, locked TINYINT DEFAULT 0 NOT NULL, template_id INT NOT NULL, INDEX IDX_3FF45C475DA0FB8 (template_id), INDEX idx_task_run_business_shift (business_date, shift), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE task_template (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, shift VARCHAR(10) NOT NULL, planned_time TIME NOT NULL, active TINYINT DEFAULT 1 NOT NULL, notes LONGTEXT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE task_run ADD CONSTRAINT FK_3FF45C475DA0FB8 FOREIGN KEY (template_id) REFERENCES task_template (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE task ADD run_date DATE NOT NULL, ADD template_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE task ADD CONSTRAINT FK_527EDB255DA0FB8 FOREIGN KEY (template_id) REFERENCES task_template (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_527EDB255DA0FB8 ON task (template_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE task_run DROP FOREIGN KEY FK_3FF45C475DA0FB8');
        $this->addSql('DROP TABLE task_run');
        $this->addSql('DROP TABLE task_template');
        $this->addSql('ALTER TABLE task DROP FOREIGN KEY FK_527EDB255DA0FB8');
        $this->addSql('DROP INDEX IDX_527EDB255DA0FB8 ON task');
        $this->addSql('ALTER TABLE task DROP run_date, DROP template_id');
    }
}
