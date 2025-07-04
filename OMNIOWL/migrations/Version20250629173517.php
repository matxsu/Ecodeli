<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250629173517 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE statutannoncelivraison (id INT AUTO_INCREMENT NOT NULL, id_annonce_livraison_id INT NOT NULL, id_livreur_id INT NOT NULL, id_lieu_arrivee_proposed_id INT DEFAULT NULL, statut VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, timestamp DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', date_heure_proposed DATETIME DEFAULT NULL, date_time_arrivee_proposed DATETIME DEFAULT NULL, INDEX IDX_88977DEF64B3F926 (id_annonce_livraison_id), INDEX IDX_88977DEF5DEEE7D6 (id_livreur_id), INDEX IDX_88977DEFC8764EB2 (id_lieu_arrivee_proposed_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE statutannoncelivraison ADD CONSTRAINT FK_88977DEF64B3F926 FOREIGN KEY (id_annonce_livraison_id) REFERENCES annonceslivraisons (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE statutannoncelivraison ADD CONSTRAINT FK_88977DEF5DEEE7D6 FOREIGN KEY (id_livreur_id) REFERENCES livreur (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE statutannoncelivraison ADD CONSTRAINT FK_88977DEFC8764EB2 FOREIGN KEY (id_lieu_arrivee_proposed_id) REFERENCES lieuxconnu (id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE statutannoncelivraison DROP FOREIGN KEY FK_88977DEF64B3F926
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE statutannoncelivraison DROP FOREIGN KEY FK_88977DEF5DEEE7D6
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE statutannoncelivraison DROP FOREIGN KEY FK_88977DEFC8764EB2
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE statutannoncelivraison
        SQL);
    }
}
