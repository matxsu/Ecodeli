<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250618211932 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE typesprestation ADD id_createur_particulier_id INT DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE typesprestation ADD CONSTRAINT FK_C04D4498F56128FA FOREIGN KEY (id_createur_particulier_id) REFERENCES particulier (id)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_C04D4498F56128FA ON typesprestation (id_createur_particulier_id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE typesprestation DROP FOREIGN KEY FK_C04D4498F56128FA
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX IDX_C04D4498F56128FA ON typesprestation
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE typesprestation DROP id_createur_particulier_id
        SQL);
    }
}
