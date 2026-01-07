<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260107195445 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE cash_initialization ADD coins001 INT NOT NULL, ADD coins002 INT NOT NULL, ADD coins005 INT NOT NULL, ADD coins010 INT NOT NULL, ADD coins020 INT NOT NULL, ADD coins050 INT NOT NULL, ADD coins100 INT NOT NULL, ADD coins200 INT NOT NULL, ADD bills005 INT NOT NULL, ADD bills010 INT NOT NULL, ADD bills020 INT NOT NULL, ADD bills050 INT NOT NULL, ADD bills100 INT NOT NULL, ADD bills200 INT NOT NULL, ADD bills500 INT NOT NULL, ADD book_amount NUMERIC(10, 2) NOT NULL, CHANGE initial_cash_amount total_cash NUMERIC(10, 2) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE cash_initialization ADD initial_cash_amount NUMERIC(10, 2) NOT NULL, DROP coins001, DROP coins002, DROP coins005, DROP coins010, DROP coins020, DROP coins050, DROP coins100, DROP coins200, DROP bills005, DROP bills010, DROP bills020, DROP bills050, DROP bills100, DROP bills200, DROP bills500, DROP total_cash, DROP book_amount');
    }
}
