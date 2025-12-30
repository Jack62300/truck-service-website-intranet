<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251229170901 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE planning_shift (id INT AUTO_INCREMENT NOT NULL, start_at DATETIME NOT NULL, end_at DATETIME NOT NULL, site VARCHAR(100) NOT NULL, poste VARCHAR(100) NOT NULL, statut VARCHAR(20) NOT NULL, commentaire LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, agent_id INT NOT NULL, INDEX IDX_34A781DA3414710B (agent_id), INDEX IDX_34A781DAB75363F7 (start_at), INDEX IDX_34A781DA37D3107C (end_at), INDEX IDX_34A781DA694309E4 (site), INDEX IDX_34A781DA7C890FAB (poste), INDEX IDX_34A781DAE564F0BF (statut), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE planning_shift ADD CONSTRAINT FK_34A781DA3414710B FOREIGN KEY (agent_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE planning_shift DROP FOREIGN KEY FK_34A781DA3414710B');
        $this->addSql('DROP TABLE planning_shift');
    }
}
