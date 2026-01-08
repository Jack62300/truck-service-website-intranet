<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260108121505 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE panic_alert_read (id INT AUTO_INCREMENT NOT NULL, read_at DATETIME NOT NULL, panic_alert_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_46DF00D763516F3D (panic_alert_id), INDEX IDX_46DF00D7A76ED395 (user_id), INDEX idx_panic_read_at (read_at), UNIQUE INDEX uniq_panic_alert_user (panic_alert_id, user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE panic_alert_read ADD CONSTRAINT FK_46DF00D763516F3D FOREIGN KEY (panic_alert_id) REFERENCES panic_alert (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE panic_alert_read ADD CONSTRAINT FK_46DF00D7A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE panic_alert_read DROP FOREIGN KEY FK_46DF00D763516F3D');
        $this->addSql('ALTER TABLE panic_alert_read DROP FOREIGN KEY FK_46DF00D7A76ED395');
        $this->addSql('DROP TABLE panic_alert_read');
    }
}
