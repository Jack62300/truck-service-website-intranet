<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260121180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create fire_control_photo table for storing photos of fire control anomalies';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE fire_control_photo (
            id INT AUTO_INCREMENT NOT NULL,
            control_id INT NOT NULL,
            filename VARCHAR(255) NOT NULL,
            original_name VARCHAR(255) DEFAULT NULL,
            uploaded_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_FIRE_CONTROL_PHOTO_CONTROL (control_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE fire_control_photo ADD CONSTRAINT FK_FIRE_CONTROL_PHOTO_CONTROL FOREIGN KEY (control_id) REFERENCES fire_control (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE fire_control_photo DROP FOREIGN KEY FK_FIRE_CONTROL_PHOTO_CONTROL');
        $this->addSql('DROP TABLE fire_control_photo');
    }
}
