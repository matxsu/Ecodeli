<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250615212019 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE typesprestation CHANGE compte_submit_id compte_submit_id INT NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE typesprestation ADD CONSTRAINT FK_C04D4498492535E5 FOREIGN KEY (compte_submit_id) REFERENCES compte (id)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_C04D4498492535E5 ON typesprestation (compte_submit_id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE typesprestation DROP FOREIGN KEY FK_C04D4498492535E5
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX IDX_C04D4498492535E5 ON typesprestation
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE typesprestation CHANGE compte_submit_id compte_submit_id INT DEFAULT NULL
        SQL);
    }
}
