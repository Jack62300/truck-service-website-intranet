<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260116124917 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE shift_configuration (id INT AUTO_INCREMENT NOT NULL, shift_type VARCHAR(20) NOT NULL, label VARCHAR(100) NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL, updated_at DATETIME NOT NULL, updated_by_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_DEA09CEDB9E728E6 (shift_type), INDEX IDX_DEA09CED896DBBDE (updated_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE shift_configuration ADD CONSTRAINT FK_DEA09CED896DBBDE FOREIGN KEY (updated_by_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE shift_configuration DROP FOREIGN KEY FK_DEA09CED896DBBDE');
        $this->addSql('DROP TABLE shift_configuration');
    }
}
