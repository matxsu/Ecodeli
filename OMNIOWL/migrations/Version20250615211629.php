<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration pour ajouter la relation compte_submit à typesprestation
 */
final class Version20250615211629 extends AbstractMigration
{
	public function getDescription(): string
	{
		return 'Ajouter la colonne compte_submit_id à la table typesprestation';
	}

	public function up(Schema $schema): void
	{
		// Ajouter la colonne compte_submit_id (nullable pour les données existantes)
		$this->addSql('ALTER TABLE typesprestation ADD compte_submit_id INT DEFAULT NULL');

		// Créer l'index
		$this->addSql('CREATE INDEX IDX_C04D4498492535E5 ON typesprestation (compte_submit_id)');

		// Ajouter la contrainte de clé étrangère
		$this->addSql('ALTER TABLE typesprestation ADD CONSTRAINT FK_C04D4498492535E5 FOREIGN KEY (compte_submit_id) REFERENCES compte (id)');
	}

	public function down(Schema $schema): void
	{
		// Supprimer la contrainte de clé étrangère
		$this->addSql('ALTER TABLE typesprestation DROP FOREIGN KEY FK_C04D4498492535E5');

		// Supprimer l'index
		$this->addSql('DROP INDEX IDX_C04D4498492535E5 ON typesprestation');

		// Supprimer la colonne
		$this->addSql('ALTER TABLE typesprestation DROP compte_submit_id');
	}
}
