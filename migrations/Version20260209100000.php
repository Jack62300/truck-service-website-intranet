<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260209100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add user_id to device_tokens for JWT authentication';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE device_tokens ADD user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE device_tokens ADD CONSTRAINT FK_CB05AB55A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_CB05AB55A76ED395 ON device_tokens (user_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE device_tokens DROP FOREIGN KEY FK_CB05AB55A76ED395');
        $this->addSql('DROP INDEX IDX_CB05AB55A76ED395 ON device_tokens');
        $this->addSql('ALTER TABLE device_tokens DROP user_id');
    }
}
