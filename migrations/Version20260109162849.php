<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260109162849 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE time_off_balance (id INT AUTO_INCREMENT NOT NULL, year INT NOT NULL, type VARCHAR(50) NOT NULL, balance DOUBLE PRECISION NOT NULL, comment LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, user_id INT NOT NULL, updated_by_id INT DEFAULT NULL, INDEX IDX_38867A08A76ED395 (user_id), INDEX IDX_38867A08896DBBDE (updated_by_id), UNIQUE INDEX unique_user_year_type (user_id, year, type), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE time_off_balance ADD CONSTRAINT FK_38867A08A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE time_off_balance ADD CONSTRAINT FK_38867A08896DBBDE FOREIGN KEY (updated_by_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE time_off_balance DROP FOREIGN KEY FK_38867A08A76ED395');
        $this->addSql('ALTER TABLE time_off_balance DROP FOREIGN KEY FK_38867A08896DBBDE');
        $this->addSql('DROP TABLE time_off_balance');
    }
}
