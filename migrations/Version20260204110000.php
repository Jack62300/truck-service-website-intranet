<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration: Create chock_loan table for wooden chock loan tracking
 */
final class Version20260204110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create chock_loan table for wooden chock loan tracking';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE chock_loan (
            id INT AUTO_INCREMENT NOT NULL,
            consumable_id INT NOT NULL,
            loaned_by_id INT NOT NULL,
            returned_by_id INT DEFAULT NULL,
            plate VARCHAR(50) NOT NULL,
            parking_area VARCHAR(20) NOT NULL,
            spot_id VARCHAR(50) NOT NULL,
            quantity INT NOT NULL,
            status VARCHAR(20) NOT NULL,
            loaned_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            returned_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            note LONGTEXT DEFAULT NULL,
            INDEX idx_chock_loan_status (status),
            INDEX idx_chock_loan_loaned_at (loaned_at),
            INDEX idx_chock_loan_plate (plate),
            INDEX IDX_CHOCK_LOAN_CONSUMABLE (consumable_id),
            INDEX IDX_CHOCK_LOAN_LOANED_BY (loaned_by_id),
            INDEX IDX_CHOCK_LOAN_RETURNED_BY (returned_by_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE chock_loan ADD CONSTRAINT FK_CHOCK_LOAN_CONSUMABLE FOREIGN KEY (consumable_id) REFERENCES consumables (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE chock_loan ADD CONSTRAINT FK_CHOCK_LOAN_LOANED_BY FOREIGN KEY (loaned_by_id) REFERENCES user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE chock_loan ADD CONSTRAINT FK_CHOCK_LOAN_RETURNED_BY FOREIGN KEY (returned_by_id) REFERENCES user (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE chock_loan DROP FOREIGN KEY FK_CHOCK_LOAN_CONSUMABLE');
        $this->addSql('ALTER TABLE chock_loan DROP FOREIGN KEY FK_CHOCK_LOAN_LOANED_BY');
        $this->addSql('ALTER TABLE chock_loan DROP FOREIGN KEY FK_CHOCK_LOAN_RETURNED_BY');
        $this->addSql('DROP TABLE chock_loan');
    }
}
