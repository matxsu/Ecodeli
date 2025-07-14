<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250711084447 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE annoncesprestataire DROP INDEX UNIQ_93654B675D21E2, ADD INDEX IDX_93654B675D21E2 (annonce_parent_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE annoncesprestataire DROP INDEX IDX_93654B675D21E2, ADD UNIQUE INDEX UNIQ_93654B675D21E2 (annonce_parent_id)');
    }
}
