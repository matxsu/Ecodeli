<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250711173827 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE annonceslivraisons DROP INDEX UNIQ_45206F275D21E2, ADD INDEX IDX_45206F275D21E2 (annonce_parent_id)');
        $this->addSql('ALTER TABLE annoncestrajets DROP INDEX UNIQ_AB9DB6D075D21E2, ADD INDEX IDX_AB9DB6D075D21E2 (annonce_parent_id)');
        $this->addSql('ALTER TABLE prestations CHANGE duree_prevu duree_prevu TIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE prestations CHANGE duree_prevu duree_prevu TIME NOT NULL');
        $this->addSql('ALTER TABLE annoncestrajets DROP INDEX IDX_AB9DB6D075D21E2, ADD UNIQUE INDEX UNIQ_AB9DB6D075D21E2 (annonce_parent_id)');
        $this->addSql('ALTER TABLE annonceslivraisons DROP INDEX IDX_45206F275D21E2, ADD UNIQUE INDEX UNIQ_45206F275D21E2 (annonce_parent_id)');
    }
}
