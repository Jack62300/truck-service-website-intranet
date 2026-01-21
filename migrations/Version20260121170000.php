<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260121170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create parking_data table for persistent parking storage';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE parking_data (
            id INT AUTO_INCREMENT NOT NULL,
            data_key VARCHAR(50) NOT NULL,
            data JSON NOT NULL,
            updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            UNIQUE INDEX UNIQ_parking_data_key (data_key),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('INSERT INTO parking_data (data_key, data, updated_at) VALUES (\'main\', \'{"p1":{},"p2":{},"frigo":{},"extra":{}}\', NOW())');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE parking_data');
    }
}
