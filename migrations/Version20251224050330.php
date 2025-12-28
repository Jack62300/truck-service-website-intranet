<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251224050330 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE task_board (id INT AUTO_INCREMENT NOT NULL, board_date DATE NOT NULL, shift VARCHAR(10) NOT NULL, saved_at DATETIME DEFAULT NULL, pdf_path VARCHAR(255) DEFAULT NULL, locked TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE task ADD board_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE task ADD CONSTRAINT FK_527EDB25E7EC5785 FOREIGN KEY (board_id) REFERENCES task_board (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_527EDB25E7EC5785 ON task (board_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE task_board');
        $this->addSql('ALTER TABLE task DROP FOREIGN KEY FK_527EDB25E7EC5785');
        $this->addSql('DROP INDEX IDX_527EDB25E7EC5785 ON task');
        $this->addSql('ALTER TABLE task DROP board_id');
    }
}
