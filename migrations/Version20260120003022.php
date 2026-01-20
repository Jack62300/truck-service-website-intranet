<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260120003022 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE INDEX idx_bon_intervention_status ON bon_intervention (status)');
        $this->addSql('CREATE INDEX idx_bon_intervention_date ON bon_intervention (date)');
        $this->addSql('CREATE INDEX idx_bon_intervention_site_status ON bon_intervention (site_id, status)');
        $this->addSql('ALTER TABLE checkpoint RENAME INDEX idx_checkpoint_client TO IDX_F00F7BE19EB6921');
        $this->addSql('CREATE INDEX idx_consumable_log_created ON consumable_logs (created_at)');
        $this->addSql('CREATE INDEX idx_consumable_log_consumable_action ON consumable_logs (consumable_id, action)');
        $this->addSql('CREATE INDEX idx_key_loan_returned ON key_loan (returned_at)');
        $this->addSql('CREATE INDEX idx_key_loan_loaned ON key_loan (loaned_at)');
        $this->addSql('CREATE INDEX idx_key_loan_key_returned ON key_loan (key_entity_id, returned_at)');
        $this->addSql('CREATE INDEX idx_passage_consigne_sector ON passage_consigne (sector)');
        $this->addSql('CREATE INDEX idx_passage_consigne_created ON passage_consigne (created_at)');
        $this->addSql('ALTER TABLE patrol_route RENAME INDEX idx_patrol_route_client TO IDX_93D1391219EB6921');
        $this->addSql('ALTER TABLE site_key DROP FOREIGN KEY `FK_site_key_site`');
        $this->addSql('ALTER TABLE site_key ADD CONSTRAINT FK_7E0D9A89F6BD1646 FOREIGN KEY (site_id) REFERENCES site (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE site_key RENAME INDEX idx_site_key_site TO IDX_7E0D9A89F6BD1646');
        $this->addSql('CREATE INDEX idx_time_off_status ON time_off (status)');
        $this->addSql('CREATE INDEX idx_time_off_start ON time_off (start_date)');
        $this->addSql('CREATE INDEX idx_time_off_end ON time_off (end_date)');
        $this->addSql('CREATE INDEX idx_time_off_user_status ON time_off (user_id, status)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX idx_bon_intervention_status ON bon_intervention');
        $this->addSql('DROP INDEX idx_bon_intervention_date ON bon_intervention');
        $this->addSql('DROP INDEX idx_bon_intervention_site_status ON bon_intervention');
        $this->addSql('ALTER TABLE checkpoint RENAME INDEX idx_f00f7be19eb6921 TO IDX_checkpoint_client');
        $this->addSql('DROP INDEX idx_consumable_log_created ON consumable_logs');
        $this->addSql('DROP INDEX idx_consumable_log_consumable_action ON consumable_logs');
        $this->addSql('DROP INDEX idx_key_loan_returned ON key_loan');
        $this->addSql('DROP INDEX idx_key_loan_loaned ON key_loan');
        $this->addSql('DROP INDEX idx_key_loan_key_returned ON key_loan');
        $this->addSql('DROP INDEX idx_passage_consigne_sector ON passage_consigne');
        $this->addSql('DROP INDEX idx_passage_consigne_created ON passage_consigne');
        $this->addSql('ALTER TABLE patrol_route RENAME INDEX idx_93d1391219eb6921 TO IDX_patrol_route_client');
        $this->addSql('ALTER TABLE site_key DROP FOREIGN KEY FK_7E0D9A89F6BD1646');
        $this->addSql('ALTER TABLE site_key ADD CONSTRAINT `FK_site_key_site` FOREIGN KEY (site_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE site_key RENAME INDEX idx_7e0d9a89f6bd1646 TO IDX_site_key_site');
        $this->addSql('DROP INDEX idx_time_off_status ON time_off');
        $this->addSql('DROP INDEX idx_time_off_start ON time_off');
        $this->addSql('DROP INDEX idx_time_off_end ON time_off');
        $this->addSql('DROP INDEX idx_time_off_user_status ON time_off');
    }
}
