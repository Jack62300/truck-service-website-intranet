<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260121100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create fire control tables (fire_equipment_type, fire_equipment, fire_control)';
    }

    public function up(Schema $schema): void
    {
        // Fire Equipment Type table
        $this->addSql('CREATE TABLE fire_equipment_type (
            id INT AUTO_INCREMENT NOT NULL,
            name VARCHAR(100) NOT NULL,
            code VARCHAR(20) NOT NULL,
            icon VARCHAR(50) DEFAULT NULL,
            color VARCHAR(7) DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            display_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            UNIQUE INDEX UNIQ_fire_type_code (code),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Fire Equipment table
        $this->addSql('CREATE TABLE fire_equipment (
            id INT AUTO_INCREMENT NOT NULL,
            type_id INT NOT NULL,
            number VARCHAR(50) NOT NULL,
            sector VARCHAR(100) NOT NULL,
            description LONGTEXT DEFAULT NULL,
            location VARCHAR(255) DEFAULT NULL,
            last_maintenance_date DATE DEFAULT NULL,
            next_maintenance_date DATE DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_fire_equipment_type (type_id),
            INDEX IDX_fire_equipment_sector (sector),
            PRIMARY KEY(id),
            CONSTRAINT FK_fire_equipment_type FOREIGN KEY (type_id) REFERENCES fire_equipment_type (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Fire Control table
        $this->addSql('CREATE TABLE fire_control (
            id INT AUTO_INCREMENT NOT NULL,
            equipment_id INT NOT NULL,
            agent_id INT NOT NULL,
            status VARCHAR(20) NOT NULL,
            comment LONGTEXT DEFAULT NULL,
            controlled_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_fire_control_equipment (equipment_id),
            INDEX IDX_fire_control_agent (agent_id),
            INDEX IDX_fire_control_date (controlled_at),
            PRIMARY KEY(id),
            CONSTRAINT FK_fire_control_equipment FOREIGN KEY (equipment_id) REFERENCES fire_equipment (id),
            CONSTRAINT FK_fire_control_agent FOREIGN KEY (agent_id) REFERENCES user (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Insert default equipment types
        $this->addSql("INSERT INTO fire_equipment_type (name, code, icon, color, is_active, display_order, created_at) VALUES
            ('Extincteur', 'EXT', 'fas fa-fire-extinguisher', '#dc3545', 1, 1, NOW()),
            ('RIA', 'RIA', 'fas fa-tint', '#0d6efd', 1, 2, NOW()),
            ('SSI', 'SSI', 'fas fa-bell', '#fd7e14', 1, 3, NOW()),
            ('Déclencheur Manuel', 'DM', 'fas fa-hand-point-up', '#198754', 1, 4, NOW())
        ");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE fire_control');
        $this->addSql('DROP TABLE fire_equipment');
        $this->addSql('DROP TABLE fire_equipment_type');
    }
}
