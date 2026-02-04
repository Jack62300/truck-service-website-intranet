<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Add performance indexes to frequently queried columns
 */
final class Version20260204100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add database indexes for performance optimization';
    }

    public function up(Schema $schema): void
    {
        // User indexes
        $this->addSql('CREATE INDEX idx_user_is_active ON user (is_active)');

        // Ticket indexes
        $this->addSql('CREATE INDEX idx_ticket_status ON ticket (status)');
        $this->addSql('CREATE INDEX idx_ticket_created_at ON ticket (created_at)');
        $this->addSql('CREATE INDEX idx_ticket_created_by ON ticket (created_by_id)');

        // TicketMessage indexes
        $this->addSql('CREATE INDEX idx_ticket_message_ticket ON ticket_message (ticket_id)');
        $this->addSql('CREATE INDEX idx_ticket_message_created_at ON ticket_message (created_at)');

        // EntryLog indexes
        $this->addSql('CREATE INDEX idx_entry_log_date_entree ON entry_log (date_entree)');
        $this->addSql('CREATE INDEX idx_entry_log_date_sortie ON entry_log (date_sortie)');
        $this->addSql('CREATE INDEX idx_entry_log_present ON entry_log (present)');

        // IncidentReport indexes
        $this->addSql('CREATE INDEX idx_incident_type ON incident_report (type)');
        $this->addSql('CREATE INDEX idx_incident_occurred_at ON incident_report (occurred_at)');
        $this->addSql('CREATE INDEX idx_incident_created_at ON incident_report (created_at)');
        $this->addSql('CREATE INDEX idx_incident_is_finalized ON incident_report (is_finalized)');

        // ControleVehicule indexes
        $this->addSql('CREATE INDEX idx_controle_date ON controle_vehicule (date_controle)');
        $this->addSql('CREATE INDEX idx_controle_valide ON controle_vehicule (valide)');
    }

    public function down(Schema $schema): void
    {
        // User indexes
        $this->addSql('DROP INDEX idx_user_is_active ON user');

        // Ticket indexes
        $this->addSql('DROP INDEX idx_ticket_status ON ticket');
        $this->addSql('DROP INDEX idx_ticket_created_at ON ticket');
        $this->addSql('DROP INDEX idx_ticket_created_by ON ticket');

        // TicketMessage indexes
        $this->addSql('DROP INDEX idx_ticket_message_ticket ON ticket_message');
        $this->addSql('DROP INDEX idx_ticket_message_created_at ON ticket_message');

        // EntryLog indexes
        $this->addSql('DROP INDEX idx_entry_log_date_entree ON entry_log');
        $this->addSql('DROP INDEX idx_entry_log_date_sortie ON entry_log');
        $this->addSql('DROP INDEX idx_entry_log_present ON entry_log');

        // IncidentReport indexes
        $this->addSql('DROP INDEX idx_incident_type ON incident_report');
        $this->addSql('DROP INDEX idx_incident_occurred_at ON incident_report');
        $this->addSql('DROP INDEX idx_incident_created_at ON incident_report');
        $this->addSql('DROP INDEX idx_incident_is_finalized ON incident_report');

        // ControleVehicule indexes
        $this->addSql('DROP INDEX idx_controle_date ON controle_vehicule');
        $this->addSql('DROP INDEX idx_controle_valide ON controle_vehicule');
    }
}
