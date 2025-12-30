<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251229212139 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE planning_agent_color (id INT AUTO_INCREMENT NOT NULL, color_hex VARCHAR(7) NOT NULL, user_id INT NOT NULL, UNIQUE INDEX uniq_planning_agent_color_user (user_id), UNIQUE INDEX uniq_planning_agent_color_color (color_hex), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE planning_agent_color ADD CONSTRAINT FK_12D3A0C8A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE planning_agent_color DROP FOREIGN KEY FK_12D3A0C8A76ED395');
        $this->addSql('DROP TABLE planning_agent_color');
    }
}
