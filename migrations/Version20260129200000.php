<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260129200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create ticket_category, ticket and ticket_message tables with initial categories';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE ticket_category (
            id INT AUTO_INCREMENT NOT NULL,
            name VARCHAR(100) NOT NULL,
            color VARCHAR(20) NOT NULL,
            icon VARCHAR(50) NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE ticket (
            id INT AUTO_INCREMENT NOT NULL,
            category_id INT NOT NULL,
            created_by_id INT NOT NULL,
            subject VARCHAR(255) NOT NULL,
            description LONGTEXT NOT NULL,
            status VARCHAR(50) NOT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_97A0ADA312469DE2 (category_id),
            INDEX IDX_97A0ADA3B03A8386 (created_by_id),
            PRIMARY KEY(id),
            CONSTRAINT FK_ticket_category FOREIGN KEY (category_id) REFERENCES ticket_category (id),
            CONSTRAINT FK_ticket_user FOREIGN KEY (created_by_id) REFERENCES user (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE ticket_message (
            id INT AUTO_INCREMENT NOT NULL,
            ticket_id INT NOT NULL,
            author_id INT NOT NULL,
            content LONGTEXT NOT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_BA71692D700047D2 (ticket_id),
            INDEX IDX_BA71692DF675F31B (author_id),
            PRIMARY KEY(id),
            CONSTRAINT FK_ticket_message_ticket FOREIGN KEY (ticket_id) REFERENCES ticket (id) ON DELETE CASCADE,
            CONSTRAINT FK_ticket_message_user FOREIGN KEY (author_id) REFERENCES user (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Insert initial categories
        $this->addSql("INSERT INTO ticket_category (name, color, icon, is_active, created_at) VALUES
            ('Bug', '#ef4444', 'fas fa-bug', 1, NOW()),
            ('Suggestion', '#3b82f6', 'fas fa-lightbulb', 1, NOW()),
            ('Modification', '#f59e0b', 'fas fa-pen', 1, NOW()),
            ('Ajout', '#10b981', 'fas fa-plus-circle', 1, NOW())
        ");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE ticket_message');
        $this->addSql('DROP TABLE ticket');
        $this->addSql('DROP TABLE ticket_category');
    }
}
