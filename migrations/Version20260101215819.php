<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260101215819 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Migration neutralisée (schéma déjà à jour en production)';
    }

    public function up(Schema $schema): void
    {
        // Base déjà synchronisée :
        // - entry_type existe
        // - entry_motif existe
        // - entry_log.type_entree_id existe
        // - entry_log.motif_id existe
        // Rien à faire ici.
    }

    public function down(Schema $schema): void
    {
        // Rollback volontairement désactivé (sécurité prod)
    }
}
