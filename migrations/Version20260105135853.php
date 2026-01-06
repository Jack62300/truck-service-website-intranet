<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260105135853 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE passage_consigne (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, description LONGTEXT NOT NULL, photos JSON DEFAULT NULL, created_by_id INT NOT NULL, INDEX IDX_6B13DB6FB03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE passage_consigne ADD CONSTRAINT FK_6B13DB6FB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id)');
        $this->addSql('DROP INDEX uniq_parking_number ON parking_spot');
        $this->addSql('ALTER TABLE parking_spot CHANGE is_frigo is_frigo TINYINT DEFAULT 0 NOT NULL, CHANGE plate plate VARCHAR(255) DEFAULT NULL, CHANGE company company VARCHAR(255) DEFAULT NULL, CHANGE is_calle is_calle TINYINT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE passage_consigne DROP FOREIGN KEY FK_6B13DB6FB03A8386');
        $this->addSql('DROP TABLE passage_consigne');
        $this->addSql('ALTER TABLE parking_spot CHANGE plate plate VARCHAR(32) DEFAULT NULL, CHANGE company company VARCHAR(64) DEFAULT NULL, CHANGE is_frigo is_frigo TINYINT NOT NULL, CHANGE is_calle is_calle TINYINT NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_parking_number ON parking_spot (parking, number)');
    }
}
