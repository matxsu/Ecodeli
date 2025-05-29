-- 1. Ajout d'un admin (compte id=4 est déjà admin d'après le MCD)
INSERT INTO
	`admin` (`id`, `compte_id`)
VALUES
	(1, 4);

-- 2. Ajout des types de prestation
INSERT INTO
	`typesprestation` (`id`, `nom`, `description`)
VALUES
	(
		1,
		'Ménage',
		'Services de nettoyage de maison ou appartement'
	),
	(
		2,
		'Réparation',
		'Services de réparation d\'appareils électroniques'
	),
	(
		3,
		'Jardinage',
		'Entretien de jardin et espaces verts'
	),
	(
		4,
		'Cours particulier',
		'Cours et soutien scolaire à domicile'
	),
	(
		5,
		'Bricolage',
		'Petits travaux de bricolage à domicile'
	);

-- 3. Ajout de lieux connus
INSERT INTO
	`lieuxconnu` (
		`id`,
		`compte_submit_id`,
		`pays`,
		`region`,
		`ville`,
		`nom_rue`,
		`num_rue`,
		`code_postal`,
		`description`
	)
VALUES
	(
		1,
		1,
		'France',
		'Île-de-France',
		'Paris',
		'Rue de Rivoli',
		1,
		'75001',
		'Centre de Paris près du Louvre'
	),
	(
		2,
		2,
		'France',
		'Île-de-France',
		'Paris',
		'Avenue des Champs-Élysées',
		150,
		'75008',
		'Avenue principale de Paris'
	),
	(
		3,
		3,
		'France',
		'Île-de-France',
		'Montreuil',
		'Rue de Paris',
		45,
		'93100',
		'Rue principale de Montreuil'
	),
	(
		4,
		1,
		'France',
		'Île-de-France',
		'Saint-Denis',
		'Boulevard Marcel Sembat',
		25,
		'93200',
		'Près du stade de France'
	),
	(
		5,
		2,
		'France',
		'Provence-Alpes-Côte d\'Azur',
		'Nice',
		'Promenade des Anglais',
		100,
		'06000',
		'Front de mer à Nice'
	);

-- 4. Ajout de profils particuliers
INSERT INTO
	`particulier` (
		`id`,
		`compte_id`,
		`ville_habituelle`,
		`code_postal`
	)
VALUES
	(1, 1, 'Paris', '75008'),
	(2, 2, 'Montreuil', '93100');

-- 5. Ajout de profil commerçant
INSERT INTO
	`commercant` (`id`, `compte_id`, `nom_societe`, `siren`)
VALUES
	(1, 3, 'Pelcat Services', '123456789');

-- 6. Ajout de profil livreur
INSERT INTO
	`livreur` (
		`id`,
		`compte_id`,
		`note_moyenne`,
		`numero_permis`
	)
VALUES
	(1, 1, 4.8, 'P12345678'),
	(2, 2, 4.5, 'P87654321');

-- 7. Ajout de profil prestataire
INSERT INTO
	`prestataire` (`id`, `compte_id`, `note_moyenne`)
VALUES
	(1, 3, 4.7);

-- 8. Ajout de colis
INSERT INTO
	`colis` (
		`id`,
		`compte_submit_id`,
		`nom`,
		`hauteur`,
		`longueur`,
		`largeur`,
		`poids`,
		`couleur_maj`,
		`materiau_maj`,
		`fragile`,
		`infos`
	)
VALUES
	(
		1,
		1,
		'Ordinateur portable',
		5,
		35,
		25,
		2.5,
		'Noir',
		'Plastique',
		1,
		'Ordinateur Dell XPS neuf'
	),
	(
		2,
		2,
		'Livres universitaires',
		20,
		30,
		25,
		5.0,
		'Marron',
		'Papier',
		0,
		'Lot de 5 livres d\'informatique'
	),
	(
		3,
		3,
		'Vase ancien',
		40,
		20,
		20,
		1.5,
		'Bleu',
		'Céramique',
		1,
		'Vase de collection très fragile'
	);

-- 9. Ajout d'annonces
INSERT INTO
	`annonces` (
		`id`,
		`auteur_id`,
		`lieu_depart_connu_id`,
		`titre`,
		`description`,
		`prix`,
		`timestamp_upload`,
		`date_heure_debut_intervalle`,
		`date_heure_fin_intervalle`,
		`statut`
	)
VALUES
	(
		1,
		1,
		1,
		'Livraison d\'ordinateur urgent',
		'Besoin de faire livrer un ordinateur portable neuf rapidement',
		25.00,
		'2025-05-01 10:00:00',
		'2025-05-15 08:00:00',
		'2025-05-15 18:00:00',
		'active'
	),
	(
		2,
		2,
		2,
		'Cours de mathématiques',
		'Recherche professeur pour cours de maths niveau lycée',
		35.00,
		'2025-05-02 14:30:00',
		'2025-05-20 14:00:00',
		'2025-05-20 16:00:00',
		'active'
	),
	(
		3,
		3,
		3,
		'Transport Paris-Nice',
		'Propose trajet en voiture Paris-Nice, place pour 3 passagers',
		45.00,
		'2025-05-03 09:15:00',
		'2025-05-25 07:00:00',
		'2025-05-25 20:00:00',
		'active'
	),
	(
		4,
		1,
		4,
		'Livraison de livres',
		'Livraison de manuels universitaires',
		15.00,
		'2025-05-04 11:45:00',
		'2025-05-16 09:00:00',
		'2025-05-16 17:00:00',
		'active'
	),
	(
		5,
		3,
		5,
		'Réparation ordinateur à domicile',
		'Service de réparation d\'ordinateur à domicile',
		60.00,
		'2025-05-05 16:20:00',
		'2025-05-22 10:00:00',
		'2025-05-22 12:00:00',
		'active'
	);

-- 10. Ajout d'annonces livraisons
INSERT INTO
	`annonceslivraisons` (
		`id`,
		`lieu_arrivee_id`,
		`colis_id`,
		`annonce_parent_id`
	)
VALUES
	(1, 2, 1, 1),
	(2, 3, 2, 4);

-- 11. Ajout d'annonces prestataires
INSERT INTO
	`annoncesprestataire` (`id`, `type_presta_id`, `annonce_parent_id`)
VALUES
	(1, 4, 2),
	(2, 2, 5);

-- 12. Ajout d'annonces trajets
INSERT INTO
	`annoncestrajets` (
		`id`,
		`lieu_destination_id`,
		`annonce_parent_id`,
		`nombre_passager`
	)
VALUES
	(1, 5, 3, 3);

-- 13. Ajout des livraisons
INSERT INTO
	`livraisons` (
		`id`,
		`livreur_id`,
		`annonce_livraison_id`,
		`heure_depart_reel`,
		`duree_prevu`,
		`duree_totale`,
		`note`,
		`commentaire`
	)
VALUES
	(
		1,
		1,
		1,
		'2025-05-15 09:30:00',
		'01:00:00',
		'00:45:00',
		5.0,
		'Livraison très rapide et soignée'
	),
	(
		2,
		2,
		2,
		'2025-05-16 10:15:00',
		'00:45:00',
		'00:50:00',
		4.5,
		'Livraison dans les temps, colis en parfait état'
	);

-- 14. Ajout des statuts de livraisons
INSERT INTO
	`statutlivraison` (
		`id`,
		`livraison_parent_id`,
		`next_hop_id`,
		`timestamp_fin_statut`,
		`message`
	)
VALUES
	(
		1,
		1,
		2,
		'2025-05-15 10:15:00',
		'Livraison effectuée avec succès'
	),
	(
		2,
		2,
		3,
		'2025-05-16 11:05:00',
		'Livré au destinataire'
	);

-- 15. Ajout des prestations
INSERT INTO
	`prestations` (
		`id`,
		`annonce_prestation_parent_id`,
		`note`,
		`commentaire`,
		`date_heure_rdv`,
		`duree_prevu`
	)
VALUES
	(
		1,
		1,
		4.8,
		'Excellent cours, professeur très pédagogue',
		'2025-05-20 14:00:00',
		'02:00:00'
	),
	(
		2,
		2,
		4.5,
		'Bonne prestation, réparation efficace',
		'2025-05-22 10:00:00',
		'02:00:00'
	);

-- 16. Ajout des trajets
INSERT INTO
	`trajets` (
		`id`,
		`transporteur_id`,
		`annonce_trajet_id`,
		`date_heure_debut`,
		`duree_prevu`,
		`duree_totale`,
		`note`,
		`commentaire`
	)
VALUES
	(
		1,
		1,
		1,
		'2025-05-25 07:00:00',
		'08:00:00',
		'08:30:00',
		4.7,
		'Trajet agréable, conducteur sympathique'
	);

-- 17. Ajout des paiements
INSERT INTO
	`paiements` (
		`id`,
		`emetteur_id`,
		`destinataire_id`,
		`timestamp`,
		`montant`,
		`raison`
	)
VALUES
	(
		1,
		2,
		1,
		'2025-05-15 10:30:00',
		25.00,
		'Paiement livraison ordinateur'
	),
	(
		2,
		1,
		3,
		'2025-05-20 16:30:00',
		35.00,
		'Paiement cours de mathématiques'
	),
	(
		3,
		2,
		1,
		'2025-05-25 20:30:00',
		45.00,
		'Paiement trajet Paris-Nice'
	);

-- 18. Ajout des motifs de banissement
INSERT INTO
	`motifban` (`id`, `titre`, `ddescription`)
VALUES
	(
		1,
		'Propos inappropriés',
		'Utilisation de langage vulgaire ou discriminatoire'
	),
	(
		2,
		'Service non-rendu',
		'Facturation d\'un service non effectué'
	),
	(3, 'Fraude', 'Tentative de fraude ou escroquerie');

-- 19. Ajout des contrats
INSERT INTO
	`contrats` (
		`id`,
		`compte_id`,
		`date_debut_contrat`,
		`date_fin_contrat`,
		`type_contrat`
	)
VALUES
	(1, 1, '2025-01-01', '2026-01-01', 'Premium'),
	(2, 3, '2025-03-15', '2026-03-15', 'Business');

-- 20. Ajout des événements
INSERT INTO
	`evenement` (
		`id`,
		`compte_id`,
		`annonce_id`,
		`timestamp_debut`,
		`duree`,
		`type_evenement`
	)
VALUES
	(
		1,
		1,
		1,
		'2025-05-15 09:30:00',
		'00:45:00',
		'Livraison'
	),
	(
		2,
		2,
		2,
		'2025-05-20 14:00:00',
		'02:00:00',
		'Prestation'
	),
	(
		3,
		1,
		3,
		'2025-05-25 07:00:00',
		'08:30:00',
		'Trajet'
	);

-- 21. Ajout des validations
INSERT INTO
	`validations` (
		`id`,
		`compte_id`,
		`admin_id`,
		`timestamp`,
		`commentaire`,
		`active`
	)
VALUES
	(
		1,
		1,
		1,
		'2025-04-01 10:00:00',
		'Vérification d\'identité effectuée',
		1
	),
	(
		2,
		3,
		1,
		'2025-04-05 14:30:00',
		'Documents professionnels validés',
		1
	);

-- 22. Ajout des logs
INSERT INTO
	`logs` (
		`id`,
		`compte_id`,
		`timestamp`,
		`description_action`
	)
VALUES
	(1, 1, '2025-05-01 13:25:00', 'Création de compte'),
	(2, 2, '2025-05-01 14:30:00', 'Création de compte'),
	(3, 3, '2025-05-01 14:40:00', 'Création de compte'),
	(
		4,
		1,
		'2025-05-01 15:00:00',
		'Création d\'annonce livraison'
	),
	(5, 4, '2025-05-25 14:45:00', 'Connexion admin');