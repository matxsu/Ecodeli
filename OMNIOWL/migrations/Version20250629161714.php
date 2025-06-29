<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250629161714 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE statutannonceprestations (id INT AUTO_INCREMENT NOT NULL, id_annonce_prestation_id INT NOT NULL, id_prestataire_id INT NOT NULL, statut VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, INDEX IDX_E98094A37A673EC (id_annonce_prestation_id), INDEX IDX_E98094A3835B0FB1 (id_prestataire_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE statutannonceprestations ADD CONSTRAINT FK_E98094A37A673EC FOREIGN KEY (id_annonce_prestation_id) REFERENCES annoncesprestataire (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE statutannonceprestations ADD CONSTRAINT FK_E98094A3835B0FB1 FOREIGN KEY (id_prestataire_id) REFERENCES prestataire (id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE statutannonceprestations DROP FOREIGN KEY FK_E98094A37A673EC
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE statutannonceprestations DROP FOREIGN KEY FK_E98094A3835B0FB1
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE statutannonceprestations
        SQL);
    }
}
