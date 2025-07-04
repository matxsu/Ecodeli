<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250629174214 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE statutannoncetrajet (id INT AUTO_INCREMENT NOT NULL, id_annonce_trajet_id INT NOT NULL, id_livreur_id INT NOT NULL, statut VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, timestamp DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', date_heure_proposed DATETIME DEFAULT NULL, date_heure_arrivee_proposed DATETIME DEFAULT NULL, INDEX IDX_43C65E1989022BA6 (id_annonce_trajet_id), INDEX IDX_43C65E195DEEE7D6 (id_livreur_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE statutannoncetrajet ADD CONSTRAINT FK_43C65E1989022BA6 FOREIGN KEY (id_annonce_trajet_id) REFERENCES annoncestrajets (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE statutannoncetrajet ADD CONSTRAINT FK_43C65E195DEEE7D6 FOREIGN KEY (id_livreur_id) REFERENCES livreur (id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE statutannoncetrajet DROP FOREIGN KEY FK_43C65E1989022BA6
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE statutannoncetrajet DROP FOREIGN KEY FK_43C65E195DEEE7D6
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE statutannoncetrajet
        SQL);
    }
}
