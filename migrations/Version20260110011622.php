<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260110011622 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE email_contact (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(100) NOT NULL, email VARCHAR(255) NOT NULL, name VARCHAR(255) DEFAULT NULL, description VARCHAR(500) DEFAULT NULL, is_active TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE email_log (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(100) NOT NULL, recipient VARCHAR(255) NOT NULL, subject VARCHAR(255) NOT NULL, body LONGTEXT DEFAULT NULL, status VARCHAR(50) NOT NULL, error_message LONGTEXT DEFAULT NULL, sent_at DATETIME NOT NULL, metadata JSON DEFAULT NULL, sent_by_id INT DEFAULT NULL, INDEX IDX_6FB4883A45BB98C (sent_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE email_log ADD CONSTRAINT FK_6FB4883A45BB98C FOREIGN KEY (sent_by_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE email_log DROP FOREIGN KEY FK_6FB4883A45BB98C');
        $this->addSql('DROP TABLE email_contact');
        $this->addSql('DROP TABLE email_log');
    }
}
