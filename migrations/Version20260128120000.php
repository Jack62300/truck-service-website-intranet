<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260128120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create sent_email table for admin email history';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE sent_email (
            id INT AUTO_INCREMENT NOT NULL,
            sent_by_id INT NOT NULL,
            subject VARCHAR(255) NOT NULL,
            content LONGTEXT NOT NULL,
            recipients JSON NOT NULL,
            attachments JSON DEFAULT NULL,
            template VARCHAR(50) NOT NULL,
            status VARCHAR(20) NOT NULL,
            error_message LONGTEXT DEFAULT NULL,
            sent_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            recipient_count INT NOT NULL,
            success_count INT NOT NULL,
            fail_count INT NOT NULL,
            INDEX IDX_93F3B61AA45BB98C (sent_by_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE sent_email ADD CONSTRAINT FK_93F3B61AA45BB98C FOREIGN KEY (sent_by_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE sent_email DROP FOREIGN KEY FK_93F3B61AA45BB98C');
        $this->addSql('DROP TABLE sent_email');
    }
}
