<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260109110643 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add planning system: ShiftType, TimeOff entities and convert PlanningShift to ManyToMany agents';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE planning_shift_user (planning_shift_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_210BA8E68C75EAA3 (planning_shift_id), INDEX IDX_210BA8E6A76ED395 (user_id), PRIMARY KEY (planning_shift_id, user_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE shift_type (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL, color VARCHAR(7) NOT NULL, is_active TINYINT NOT NULL, description LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE time_off (id INT AUTO_INCREMENT NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL, type VARCHAR(50) NOT NULL, status VARCHAR(20) NOT NULL, reason LONGTEXT DEFAULT NULL, rejection_reason LONGTEXT DEFAULT NULL, approved_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, user_id INT NOT NULL, approved_by_id INT DEFAULT NULL, INDEX IDX_F13D3629A76ED395 (user_id), INDEX IDX_F13D36292D234F6A (approved_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE planning_shift_user ADD CONSTRAINT FK_210BA8E68C75EAA3 FOREIGN KEY (planning_shift_id) REFERENCES planning_shift (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE planning_shift_user ADD CONSTRAINT FK_210BA8E6A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE time_off ADD CONSTRAINT FK_F13D3629A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE time_off ADD CONSTRAINT FK_F13D36292D234F6A FOREIGN KEY (approved_by_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE planning_shift DROP FOREIGN KEY `FK_34A781DA3414710B`');
        $this->addSql('DROP INDEX IDX_34A781DA3414710B ON planning_shift');
        $this->addSql('ALTER TABLE planning_shift ADD created_by_id INT DEFAULT NULL, ADD updated_by_id INT DEFAULT NULL, DROP agent_id');
        $this->addSql('ALTER TABLE planning_shift ADD CONSTRAINT FK_34A781DAB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE planning_shift ADD CONSTRAINT FK_34A781DA896DBBDE FOREIGN KEY (updated_by_id) REFERENCES user (id)');
        $this->addSql('CREATE INDEX IDX_34A781DAB03A8386 ON planning_shift (created_by_id)');
        $this->addSql('CREATE INDEX IDX_34A781DA896DBBDE ON planning_shift (updated_by_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE planning_shift_user DROP FOREIGN KEY FK_210BA8E68C75EAA3');
        $this->addSql('ALTER TABLE planning_shift_user DROP FOREIGN KEY FK_210BA8E6A76ED395');
        $this->addSql('ALTER TABLE time_off DROP FOREIGN KEY FK_F13D3629A76ED395');
        $this->addSql('ALTER TABLE time_off DROP FOREIGN KEY FK_F13D36292D234F6A');
        $this->addSql('DROP TABLE planning_shift_user');
        $this->addSql('DROP TABLE shift_type');
        $this->addSql('DROP TABLE time_off');
        $this->addSql('ALTER TABLE planning_shift DROP FOREIGN KEY FK_34A781DAB03A8386');
        $this->addSql('ALTER TABLE planning_shift DROP FOREIGN KEY FK_34A781DA896DBBDE');
        $this->addSql('DROP INDEX IDX_34A781DAB03A8386 ON planning_shift');
        $this->addSql('DROP INDEX IDX_34A781DA896DBBDE ON planning_shift');
        $this->addSql('ALTER TABLE planning_shift ADD agent_id INT NOT NULL, DROP created_by_id, DROP updated_by_id');
        $this->addSql('ALTER TABLE planning_shift ADD CONSTRAINT `FK_34A781DA3414710B` FOREIGN KEY (agent_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_34A781DA3414710B ON planning_shift (agent_id)');
    }
}
