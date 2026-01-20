<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260119210000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add client_id to patrol_route for security sector rounds';
    }

    public function up(Schema $schema): void
    {
        // Add client_id column
        $this->addSql('ALTER TABLE patrol_route ADD client_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE patrol_route ADD CONSTRAINT FK_patrol_route_client FOREIGN KEY (client_id) REFERENCES client (id)');
        $this->addSql('CREATE INDEX IDX_patrol_route_client ON patrol_route (client_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE patrol_route DROP FOREIGN KEY FK_patrol_route_client');
        $this->addSql('DROP INDEX IDX_patrol_route_client ON patrol_route');
        $this->addSql('ALTER TABLE patrol_route DROP client_id');
    }
}
