<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260101112648 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE controle_item (id INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(120) NOT NULL, position INT DEFAULT 0 NOT NULL, actif TINYINT DEFAULT 1 NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE controle_item_resultat (id INT AUTO_INCREMENT NOT NULL, ok TINYINT DEFAULT 1 NOT NULL, commentaire LONGTEXT DEFAULT NULL, controle_id INT NOT NULL, item_id INT NOT NULL, INDEX IDX_38DACFFA758926A6 (controle_id), INDEX IDX_38DACFFA126F525E (item_id), UNIQUE INDEX uniq_controle_item (controle_id, item_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE controle_vehicule (id INT AUTO_INCREMENT NOT NULL, agent VARCHAR(120) NOT NULL, date_controle DATETIME NOT NULL, heure_prise TIME NOT NULL, heure_fin TIME DEFAULT NULL, valide TINYINT DEFAULT 0 NOT NULL, bruit_suspect TINYINT DEFAULT 0 NOT NULL, probleme_freinage TINYINT DEFAULT 0 NOT NULL, direction_difficile TINYINT DEFAULT 0 NOT NULL, observations LONGTEXT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE controle_item_resultat ADD CONSTRAINT FK_38DACFFA758926A6 FOREIGN KEY (controle_id) REFERENCES controle_vehicule (id)');
        $this->addSql('ALTER TABLE controle_item_resultat ADD CONSTRAINT FK_38DACFFA126F525E FOREIGN KEY (item_id) REFERENCES controle_item (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE controle_item_resultat DROP FOREIGN KEY FK_38DACFFA758926A6');
        $this->addSql('ALTER TABLE controle_item_resultat DROP FOREIGN KEY FK_38DACFFA126F525E');
        $this->addSql('DROP TABLE controle_item');
        $this->addSql('DROP TABLE controle_item_resultat');
        $this->addSql('DROP TABLE controle_vehicule');
    }
}
