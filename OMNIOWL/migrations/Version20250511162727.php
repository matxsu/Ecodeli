<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250511162727 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE admin (id INT AUTO_INCREMENT NOT NULL, compte_id INT NOT NULL, UNIQUE INDEX UNIQ_880E0D76F2C56620 (compte_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE bannissement (id INT AUTO_INCREMENT NOT NULL, compte_id INT NOT NULL, motif_id INT NOT NULL, admin_id INT NOT NULL, timestamp DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', commentaire LONGTEXT NOT NULL, INDEX IDX_906F3098F2C56620 (compte_id), INDEX IDX_906F3098D0EEB819 (motif_id), INDEX IDX_906F3098642B8210 (admin_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE colis (id INT AUTO_INCREMENT NOT NULL, compte_submit_id INT NOT NULL, nom VARCHAR(255) NOT NULL, hauteur DOUBLE PRECISION NOT NULL, longueur DOUBLE PRECISION NOT NULL, largeur DOUBLE PRECISION NOT NULL, poids DOUBLE PRECISION NOT NULL, couleur_maj VARCHAR(255) DEFAULT NULL, materiau_maj VARCHAR(255) DEFAULT NULL, fragile TINYINT(1) NOT NULL, infos LONGTEXT DEFAULT NULL, INDEX IDX_470BDFF9492535E5 (compte_submit_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE commercant (id INT AUTO_INCREMENT NOT NULL, compte_id INT NOT NULL, nom_societe VARCHAR(255) NOT NULL, siren VARCHAR(9) NOT NULL, UNIQUE INDEX UNIQ_ECB4268FF2C56620 (compte_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE lieustockage (id INT AUTO_INCREMENT NOT NULL, lieu_id INT NOT NULL, longeur DOUBLE PRECISION NOT NULL, largeur DOUBLE PRECISION NOT NULL, hauteur DOUBLE PRECISION NOT NULL, prix_moyen_locationnn DOUBLE PRECISION DEFAULT NULL, INDEX IDX_5F706D0E6AB213CC (lieu_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE lieuxconnu (id INT AUTO_INCREMENT NOT NULL, compte_submit_id INT NOT NULL, pays VARCHAR(255) NOT NULL, region VARCHAR(255) NOT NULL, ville VARCHAR(255) NOT NULL, nom_rue VARCHAR(255) NOT NULL, num_rue INT NOT NULL, code_postal VARCHAR(5) NOT NULL, description LONGTEXT DEFAULT NULL, INDEX IDX_3D34AAF0492535E5 (compte_submit_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE livreur (id INT AUTO_INCREMENT NOT NULL, compte_id INT NOT NULL, note_moyenne DOUBLE PRECISION DEFAULT NULL, numero_permis VARCHAR(30) NOT NULL, UNIQUE INDEX UNIQ_EB7A4E6DF2C56620 (compte_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE motifban (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(255) NOT NULL, ddescription LONGTEXT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE particulier (id INT AUTO_INCREMENT NOT NULL, compte_id INT NOT NULL, ville_habituelle VARCHAR(255) DEFAULT NULL, code_postal VARCHAR(5) DEFAULT NULL, UNIQUE INDEX UNIQ_6CC4D4F3F2C56620 (compte_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE prestataire (id INT AUTO_INCREMENT NOT NULL, compte_id INT NOT NULL, note_moyenne DOUBLE PRECISION DEFAULT NULL, UNIQUE INDEX UNIQ_60A26480F2C56620 (compte_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE admin ADD CONSTRAINT FK_880E0D76F2C56620 FOREIGN KEY (compte_id) REFERENCES compte (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE bannissement ADD CONSTRAINT FK_906F3098F2C56620 FOREIGN KEY (compte_id) REFERENCES compte (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE bannissement ADD CONSTRAINT FK_906F3098D0EEB819 FOREIGN KEY (motif_id) REFERENCES motifban (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE bannissement ADD CONSTRAINT FK_906F3098642B8210 FOREIGN KEY (admin_id) REFERENCES admin (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE colis ADD CONSTRAINT FK_470BDFF9492535E5 FOREIGN KEY (compte_submit_id) REFERENCES compte (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE commercant ADD CONSTRAINT FK_ECB4268FF2C56620 FOREIGN KEY (compte_id) REFERENCES compte (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE lieustockage ADD CONSTRAINT FK_5F706D0E6AB213CC FOREIGN KEY (lieu_id) REFERENCES lieustockage (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE lieuxconnu ADD CONSTRAINT FK_3D34AAF0492535E5 FOREIGN KEY (compte_submit_id) REFERENCES compte (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE livreur ADD CONSTRAINT FK_EB7A4E6DF2C56620 FOREIGN KEY (compte_id) REFERENCES compte (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE particulier ADD CONSTRAINT FK_6CC4D4F3F2C56620 FOREIGN KEY (compte_id) REFERENCES compte (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE prestataire ADD CONSTRAINT FK_60A26480F2C56620 FOREIGN KEY (compte_id) REFERENCES compte (id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE admin DROP FOREIGN KEY FK_880E0D76F2C56620
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE bannissement DROP FOREIGN KEY FK_906F3098F2C56620
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE bannissement DROP FOREIGN KEY FK_906F3098D0EEB819
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE bannissement DROP FOREIGN KEY FK_906F3098642B8210
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE colis DROP FOREIGN KEY FK_470BDFF9492535E5
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE commercant DROP FOREIGN KEY FK_ECB4268FF2C56620
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE lieustockage DROP FOREIGN KEY FK_5F706D0E6AB213CC
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE lieuxconnu DROP FOREIGN KEY FK_3D34AAF0492535E5
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE livreur DROP FOREIGN KEY FK_EB7A4E6DF2C56620
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE particulier DROP FOREIGN KEY FK_6CC4D4F3F2C56620
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE prestataire DROP FOREIGN KEY FK_60A26480F2C56620
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE admin
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE bannissement
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE colis
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE commercant
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE lieustockage
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE lieuxconnu
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE livreur
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE motifban
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE particulier
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE prestataire
        SQL);
    }
}
