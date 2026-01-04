<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260104135423 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE controle (id INT AUTO_INCREMENT NOT NULL, agent VARCHAR(100) NOT NULL, date_heure DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE controle_velo (id INT AUTO_INCREMENT NOT NULL, numero_velo INT NOT NULL, observation LONGTEXT DEFAULT NULL, controle_id INT NOT NULL, INDEX IDX_76748C78758926A6 (controle_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE parking_counter (key_name VARCHAR(32) NOT NULL, value INT NOT NULL, PRIMARY KEY (key_name)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE parking_spot (id INT AUTO_INCREMENT NOT NULL, parking VARCHAR(2) NOT NULL, number INT NOT NULL, is_frigo TINYINT NOT NULL, plate VARCHAR(32) DEFAULT NULL, company VARCHAR(64) DEFAULT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX uniq_parking_number (parking, number), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE controle_velo ADD CONSTRAINT FK_76748C78758926A6 FOREIGN KEY (controle_id) REFERENCES controle (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE controle_velo DROP FOREIGN KEY FK_76748C78758926A6');
        $this->addSql('DROP TABLE controle');
        $this->addSql('DROP TABLE controle_velo');
        $this->addSql('DROP TABLE parking_counter');
        $this->addSql('DROP TABLE parking_spot');
    }
}
