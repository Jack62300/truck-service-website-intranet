<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260101215819 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE entry_motif (id INT AUTO_INCREMENT NOT NULL, label VARCHAR(100) NOT NULL, UNIQUE INDEX UNIQ_3C9141DEA750E8 (label), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE entry_type (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(50) NOT NULL, UNIQUE INDEX UNIQ_28FC2F3A5E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE entry_log ADD type_entree_id INT NOT NULL, ADD motif_id INT NOT NULL, DROP type_entree, DROP motif');
        $this->addSql('ALTER TABLE entry_log ADD CONSTRAINT FK_7C8316A31BBD9800 FOREIGN KEY (type_entree_id) REFERENCES entry_type (id)');
        $this->addSql('ALTER TABLE entry_log ADD CONSTRAINT FK_7C8316A3D0EEB819 FOREIGN KEY (motif_id) REFERENCES entry_motif (id)');
        $this->addSql('CREATE INDEX IDX_7C8316A31BBD9800 ON entry_log (type_entree_id)');
        $this->addSql('CREATE INDEX IDX_7C8316A3D0EEB819 ON entry_log (motif_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE entry_motif');
        $this->addSql('DROP TABLE entry_type');
        $this->addSql('ALTER TABLE entry_log DROP FOREIGN KEY FK_7C8316A31BBD9800');
        $this->addSql('ALTER TABLE entry_log DROP FOREIGN KEY FK_7C8316A3D0EEB819');
        $this->addSql('DROP INDEX IDX_7C8316A31BBD9800 ON entry_log');
        $this->addSql('DROP INDEX IDX_7C8316A3D0EEB819 ON entry_log');
        $this->addSql('ALTER TABLE entry_log ADD type_entree VARCHAR(10) NOT NULL, ADD motif VARCHAR(50) NOT NULL, DROP type_entree_id, DROP motif_id');
    }
}
