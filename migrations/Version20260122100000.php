<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260122100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create fire_control_point and fire_control_result tables for checkpoint system';
    }

    public function up(Schema $schema): void
    {
        // Create fire_control_point table
        $this->addSql('CREATE TABLE fire_control_point (
            id INT AUTO_INCREMENT NOT NULL,
            type_id INT NOT NULL,
            name VARCHAR(150) NOT NULL,
            description LONGTEXT DEFAULT NULL,
            is_required TINYINT(1) NOT NULL DEFAULT 1,
            display_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_FIRE_CONTROL_POINT_TYPE (type_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE fire_control_point ADD CONSTRAINT FK_FIRE_CONTROL_POINT_TYPE FOREIGN KEY (type_id) REFERENCES fire_equipment_type (id) ON DELETE CASCADE');

        // Create fire_control_result table
        $this->addSql('CREATE TABLE fire_control_result (
            id INT AUTO_INCREMENT NOT NULL,
            control_id INT NOT NULL,
            control_point_id INT NOT NULL,
            is_ok TINYINT(1) NOT NULL DEFAULT 1,
            comment LONGTEXT DEFAULT NULL,
            INDEX IDX_FIRE_CONTROL_RESULT_CONTROL (control_id),
            INDEX IDX_FIRE_CONTROL_RESULT_POINT (control_point_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE fire_control_result ADD CONSTRAINT FK_FIRE_CONTROL_RESULT_CONTROL FOREIGN KEY (control_id) REFERENCES fire_control (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE fire_control_result ADD CONSTRAINT FK_FIRE_CONTROL_RESULT_POINT FOREIGN KEY (control_point_id) REFERENCES fire_control_point (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE fire_control_result DROP FOREIGN KEY FK_FIRE_CONTROL_RESULT_CONTROL');
        $this->addSql('ALTER TABLE fire_control_result DROP FOREIGN KEY FK_FIRE_CONTROL_RESULT_POINT');
        $this->addSql('DROP TABLE fire_control_result');

        $this->addSql('ALTER TABLE fire_control_point DROP FOREIGN KEY FK_FIRE_CONTROL_POINT_TYPE');
        $this->addSql('DROP TABLE fire_control_point');
    }
}
