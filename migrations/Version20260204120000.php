<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration: Add performance indexes for 24/7 high-availability
 */
final class Version20260204120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add performance indexes for 24/7 operation on FireControl, Controle, SiteActivity, NotificationPush';
    }

    public function up(Schema $schema): void
    {
        // FireControl indexes
        $this->addSql('CREATE INDEX idx_fire_control_equipment ON fire_control (equipment_id)');
        $this->addSql('CREATE INDEX idx_fire_control_agent ON fire_control (agent_id)');
        $this->addSql('CREATE INDEX idx_fire_control_date ON fire_control (controlled_at)');
        $this->addSql('CREATE INDEX idx_fire_control_status ON fire_control (status)');

        // Controle indexes
        $this->addSql('CREATE INDEX idx_controle_date_heure ON controle (date_heure)');
        $this->addSql('CREATE INDEX idx_controle_agent ON controle (agent)');

        // SiteActivity indexes
        $this->addSql('CREATE INDEX idx_site_activity_last ON site_activity (last_activity_at)');
        $this->addSql('CREATE INDEX idx_site_activity_alert ON site_activity (alert_sent_at)');

        // NotificationPush additional indexes
        $this->addSql('CREATE INDEX idx_notification_target_user ON notification_push (target_user_id)');
        $this->addSql('CREATE INDEX idx_notification_created_by ON notification_push (created_by_id)');
        $this->addSql('CREATE INDEX idx_notification_active ON notification_push (is_active)');
        $this->addSql('CREATE INDEX idx_notification_expires ON notification_push (expires_at)');
    }

    public function down(Schema $schema): void
    {
        // FireControl indexes
        $this->addSql('DROP INDEX idx_fire_control_equipment ON fire_control');
        $this->addSql('DROP INDEX idx_fire_control_agent ON fire_control');
        $this->addSql('DROP INDEX idx_fire_control_date ON fire_control');
        $this->addSql('DROP INDEX idx_fire_control_status ON fire_control');

        // Controle indexes
        $this->addSql('DROP INDEX idx_controle_date_heure ON controle');
        $this->addSql('DROP INDEX idx_controle_agent ON controle');

        // SiteActivity indexes
        $this->addSql('DROP INDEX idx_site_activity_last ON site_activity');
        $this->addSql('DROP INDEX idx_site_activity_alert ON site_activity');

        // NotificationPush additional indexes
        $this->addSql('DROP INDEX idx_notification_target_user ON notification_push');
        $this->addSql('DROP INDEX idx_notification_created_by ON notification_push');
        $this->addSql('DROP INDEX idx_notification_active ON notification_push');
        $this->addSql('DROP INDEX idx_notification_expires ON notification_push');
    }
}
