<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250617194454 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE prestations ADD id_prestataire_id INT DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE prestations ADD CONSTRAINT FK_B338D8D1835B0FB1 FOREIGN KEY (id_prestataire_id) REFERENCES prestataire (id)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_B338D8D1835B0FB1 ON prestations (id_prestataire_id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE prestations DROP FOREIGN KEY FK_B338D8D1835B0FB1
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX IDX_B338D8D1835B0FB1 ON prestations
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE prestations DROP id_prestataire_id
        SQL);
    }
}
