-- phpMyAdmin SQL Dump
-- version 5.2.1deb1+deb12u1
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost:3306
-- Généré le : mer. 18 juin 2025 à 20:46
-- Version du serveur : 10.11.11-MariaDB-0+deb12u1
-- Version de PHP : 8.2.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `OMNIOWL`
--

-- --------------------------------------------------------

--
-- Structure de la table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `compte_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `admin`
--

INSERT INTO `admin` (`id`, `compte_id`) VALUES
(1, 4);

-- --------------------------------------------------------

--
-- Structure de la table `annonces`
--

CREATE TABLE `annonces` (
  `id` int(11) NOT NULL,
  `auteur_id` int(11) NOT NULL,
  `lieu_depart_connu_id` int(11) NOT NULL,
  `titre` varchar(255) NOT NULL,
  `description` longtext DEFAULT NULL,
  `prix` double NOT NULL,
  `timestamp_upload` datetime NOT NULL COMMENT '(DC2Type:datetime_immutable)',
  `date_heure_debut_intervalle` datetime NOT NULL,
  `date_heure_fin_intervalle` datetime DEFAULT NULL,
  `statut` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `annonces`
--

INSERT INTO `annonces` (`id`, `auteur_id`, `lieu_depart_connu_id`, `titre`, `description`, `prix`, `timestamp_upload`, `date_heure_debut_intervalle`, `date_heure_fin_intervalle`, `statut`) VALUES
(2, 4, 1, 'Rendre la dignité de Pierre Chabrier !', 'Il est important de la lui rendre, car sans elle la RaceBox risque de s\'écrouler', 132, '2025-06-14 18:56:28', '2025-06-20 20:55:00', '2025-07-18 20:55:00', 'active'),
(3, 4, 1, 'Trajet veto', 'avec un chien', 15, '2025-06-15 12:09:56', '2025-06-15 16:11:00', '2025-06-24 16:14:00', 'active'),
(7, 4, 1, 'Changer mon ampoule', 'J\'aimerais qu\'on me change mon ampoule ! Elle est trop orange pour moi :)', 13.99, '2025-06-15 20:44:23', '2025-06-22 22:44:00', '2025-06-29 22:44:00', 'active'),
(8, 1, 1, 'Plomberie urgent !', 'J\'ai besoin qu\'on me vide le tuyau de toutes les saletés.', 25, '2025-06-16 20:08:52', '2025-06-22 22:08:00', '2025-06-29 22:08:00', 'acceptee');

-- --------------------------------------------------------

--
-- Structure de la table `annonceslivraisons`
--

CREATE TABLE `annonceslivraisons` (
  `id` int(11) NOT NULL,
  `lieu_arrivee_id` int(11) NOT NULL,
  `colis_id` int(11) NOT NULL,
  `annonce_parent_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `annonceslivraisons`
--

INSERT INTO `annonceslivraisons` (`id`, `lieu_arrivee_id`, `colis_id`, `annonce_parent_id`) VALUES
(2, 2, 1, 2);

-- --------------------------------------------------------

--
-- Structure de la table `annoncesprestataire`
--

CREATE TABLE `annoncesprestataire` (
  `id` int(11) NOT NULL,
  `type_presta_id` int(11) NOT NULL,
  `annonce_parent_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `annoncesprestataire`
--

INSERT INTO `annoncesprestataire` (`id`, `type_presta_id`, `annonce_parent_id`) VALUES
(1, 1, 7),
(2, 2, 8);

-- --------------------------------------------------------

--
-- Structure de la table `annoncestrajets`
--

CREATE TABLE `annoncestrajets` (
  `id` int(11) NOT NULL,
  `lieu_destination_id` int(11) NOT NULL,
  `annonce_parent_id` int(11) NOT NULL,
  `nombre_passager` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `annoncestrajets`
--

INSERT INTO `annoncestrajets` (`id`, `lieu_destination_id`, `annonce_parent_id`, `nombre_passager`) VALUES
(1, 1, 3, 1);

-- --------------------------------------------------------

--
-- Structure de la table `bannissement`
--

CREATE TABLE `bannissement` (
  `id` int(11) NOT NULL,
  `compte_id` int(11) NOT NULL,
  `motif_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `timestamp` datetime NOT NULL COMMENT '(DC2Type:datetime_immutable)',
  `commentaire` longtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `casier`
--

CREATE TABLE `casier` (
  `id` int(11) NOT NULL,
  `lieu_id` int(11) NOT NULL,
  `hauteur` double NOT NULL,
  `longeur` double NOT NULL,
  `largeur` double NOT NULL,
  `disponible` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `codecasier`
--

CREATE TABLE `codecasier` (
  `id` int(11) NOT NULL,
  `casier_id` int(11) NOT NULL,
  `statut_id` int(11) NOT NULL,
  `code_client` varchar(6) NOT NULL,
  `code_livreur` varchar(6) NOT NULL,
  `code_admin` varchar(6) NOT NULL,
  `actif` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `colis`
--

CREATE TABLE `colis` (
  `id` int(11) NOT NULL,
  `compte_submit_id` int(11) NOT NULL,
  `nom` varchar(255) NOT NULL,
  `hauteur` double NOT NULL,
  `longueur` double NOT NULL,
  `largeur` double NOT NULL,
  `poids` double NOT NULL,
  `couleur_maj` varchar(255) DEFAULT NULL,
  `materiau_maj` varchar(255) DEFAULT NULL,
  `fragile` tinyint(1) NOT NULL,
  `infos` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `colis`
--

INSERT INTO `colis` (`id`, `compte_submit_id`, `nom`, `hauteur`, `longueur`, `largeur`, `poids`, `couleur_maj`, `materiau_maj`, `fragile`, `infos`) VALUES
(1, 4, 'Chèque', 8, 17.5, 1, 0.1, 'Blanc', 'Papier', 1, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `commercant`
--

CREATE TABLE `commercant` (
  `id` int(11) NOT NULL,
  `compte_id` int(11) NOT NULL,
  `nom_societe` varchar(255) NOT NULL,
  `siren` varchar(9) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `commercant`
--

INSERT INTO `commercant` (`id`, `compte_id`, `nom_societe`, `siren`) VALUES
(1, 4, 'OMNIOWL S.A.S.', '667');

-- --------------------------------------------------------

--
-- Structure de la table `compte`
--

CREATE TABLE `compte` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `nom` varchar(255) NOT NULL,
  `prenom` varchar(255) NOT NULL,
  `date_naissance` date NOT NULL,
  `passwd_hash` varchar(255) NOT NULL,
  `date_creation_compte` datetime NOT NULL COMMENT '(DC2Type:datetime_immutable)',
  `id_stripe` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `compte`
--

INSERT INTO `compte` (`id`, `email`, `nom`, `prenom`, `date_naissance`, `passwd_hash`, `date_creation_compte`, `id_stripe`) VALUES
(1, 'mr.elattar.hicham@gmail.com', 'El Attar', 'Ahmed', '2004-03-20', '$2y$10$MwvVVHei0E5ID1.XkiBszu82gBT.rGfkky9LhbhZszig5BP7/PAeK', '2025-05-01 13:21:18', NULL),
(2, 'mathis.ngoo@gmail.com', 'Ngo', 'Mathis', '2004-12-29', '$2y$10$eW4HmcE2NT1W01aTLbpeiOVZX2/zcAkkhmY37mnCg3xfUW6vB.uZq', '2025-05-01 14:24:41', NULL),
(3, 'arthur.pelcat@gmail.com', 'Pelcat', 'Arthur', '1998-09-24', '$2y$10$eW4HmcE2NT1W01aTLbpeiOVZX2/zcAkkhmY37mnCg3xfUW6vB.uZq', '2025-05-01 14:26:40', NULL),
(4, 'admin@test.com', 'Admin', 'Test', '2001-01-12', '$2y$12$ZFI9bUvIxAmMQqKZom1cJuSGEjdidqrxc8melVPc/lk58q8gurfEC', '2025-05-25 14:41:09', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `contrats`
--

CREATE TABLE `contrats` (
  `id` int(11) NOT NULL,
  `compte_id` int(11) NOT NULL,
  `date_debut_contrat` date NOT NULL,
  `date_fin_contrat` date NOT NULL,
  `type_contrat` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `doctrine_migration_versions`
--

CREATE TABLE `doctrine_migration_versions` (
  `version` varchar(191) NOT NULL,
  `executed_at` datetime DEFAULT NULL,
  `execution_time` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Déchargement des données de la table `doctrine_migration_versions`
--

INSERT INTO `doctrine_migration_versions` (`version`, `executed_at`, `execution_time`) VALUES
('DoctrineMigrations\\Version20250430215917', '2025-04-30 22:01:02', 47),
('DoctrineMigrations\\Version20250511162727', '2025-05-11 16:28:00', 1156),
('DoctrineMigrations\\Version20250615215612', '2025-06-15 21:56:24', 45),
('DoctrineMigrations\\Version20250617194454', '2025-06-17 19:45:07', 52);

-- --------------------------------------------------------

--
-- Structure de la table `evenement`
--

CREATE TABLE `evenement` (
  `id` int(11) NOT NULL,
  `compte_id` int(11) NOT NULL,
  `annonce_id` int(11) NOT NULL,
  `timestamp_debut` datetime NOT NULL,
  `duree` time NOT NULL,
  `type_evenement` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `lieustockage`
--

CREATE TABLE `lieustockage` (
  `id` int(11) NOT NULL,
  `lieu_id` int(11) NOT NULL,
  `longeur` double NOT NULL,
  `largeur` double NOT NULL,
  `hauteur` double NOT NULL,
  `prix_moyen_locationnn` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `lieuxconnu`
--

CREATE TABLE `lieuxconnu` (
  `id` int(11) NOT NULL,
  `compte_submit_id` int(11) NOT NULL,
  `pays` varchar(255) NOT NULL,
  `region` varchar(255) NOT NULL,
  `ville` varchar(255) NOT NULL,
  `nom_rue` varchar(255) NOT NULL,
  `num_rue` int(11) NOT NULL,
  `code_postal` varchar(5) NOT NULL,
  `description` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `lieuxconnu`
--

INSERT INTO `lieuxconnu` (`id`, `compte_submit_id`, `pays`, `region`, `ville`, `nom_rue`, `num_rue`, `code_postal`, `description`) VALUES
(1, 4, 'France', 'Île de France', 'Paris', 'Faubourg Saint Antoine', 242, '75012', 'ESGI NATION'),
(2, 4, 'France', 'Île de France', 'Paris', 'Rue Charles V', 14, '75004', 'AMP Holding');

-- --------------------------------------------------------

--
-- Structure de la table `livraison`
--

CREATE TABLE `livraison` (
  `id` int(11) NOT NULL,
  `nom` varchar(255) NOT NULL,
  `prenom` varchar(255) NOT NULL,
  `telephone` varchar(20) NOT NULL,
  `adresse_livraison` varchar(255) DEFAULT NULL,
  `point_relais` varchar(255) DEFAULT NULL,
  `instructions_client` longtext DEFAULT NULL,
  `type_colis` varchar(50) NOT NULL,
  `poids_colis` double NOT NULL,
  `nom_expediteur` varchar(255) NOT NULL,
  `prenom_expediteur` varchar(255) NOT NULL,
  `telephone_expediteur` varchar(20) NOT NULL,
  `adresse_expediteur` varchar(255) NOT NULL,
  `instructions_expediteur` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL COMMENT '(DC2Type:datetime_immutable)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `livraisons`
--

CREATE TABLE `livraisons` (
  `id` int(11) NOT NULL,
  `livreur_id` int(11) NOT NULL,
  `annonce_livraison_id` int(11) NOT NULL,
  `heure_depart_reel` datetime DEFAULT NULL,
  `duree_prevu` time DEFAULT NULL,
  `duree_totale` time NOT NULL,
  `note` double DEFAULT NULL,
  `commentaire` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `livreur`
--

CREATE TABLE `livreur` (
  `id` int(11) NOT NULL,
  `compte_id` int(11) NOT NULL,
  `note_moyenne` double DEFAULT NULL,
  `numero_permis` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `livreur`
--

INSERT INTO `livreur` (`id`, `compte_id`, `note_moyenne`, `numero_permis`) VALUES
(1, 4, 5, '727');

-- --------------------------------------------------------

--
-- Structure de la table `logs`
--

CREATE TABLE `logs` (
  `id` int(11) NOT NULL,
  `compte_id` int(11) NOT NULL,
  `timestamp` datetime NOT NULL COMMENT '(DC2Type:datetime_immutable)',
  `description_action` varchar(255) NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `entity_type` varchar(100) NOT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT '(DC2Type:json)' CHECK (json_valid(`old_data`)),
  `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT '(DC2Type:json)' CHECK (json_valid(`new_data`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `logs`
--

INSERT INTO `logs` (`id`, `compte_id`, `timestamp`, `description_action`, `action_type`, `entity_type`, `entity_id`, `old_data`, `new_data`, `ip_address`, `user_agent`) VALUES
(1, 4, '2025-06-10 21:05:53', 'Création d\'un nouvel enregistrement LIEUXCONNU (ID: 1)', 'CREATE', 'LIEUXCONNU', 1, NULL, '{\"pays\":\"France\",\"ville\":\"Paris\",\"adresse\":\"242 Faubourg Saint Antoine\",\"code_postal\":\"75012\"}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(2, 4, '2025-06-10 21:16:03', 'Création d\'un nouvel enregistrement LIEUXCONNU (ID: 2)', 'CREATE', 'LIEUXCONNU', 2, NULL, '{\"pays\":\"France\",\"ville\":\"Paris\",\"adresse\":\"14 Rue Charles V\",\"code_postal\":\"75004\"}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(3, 4, '2025-06-10 21:19:13', 'Création d\'un nouvel enregistrement COLIS (ID: 1)', 'CREATE', 'COLIS', 1, NULL, '{\"nom\":\"Ch\\u00e8que\",\"dimensions\":\"17.5x1x8\",\"poids\":0.1,\"fragile\":true}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(4, 4, '2025-06-10 21:20:59', 'Création d\'un nouvel enregistrement ANNONCES_LIVRAISONS (ID: 1)', 'CREATE', 'ANNONCES_LIVRAISONS', 1, NULL, '{\"titre\":\"Livraison de la dignit\\u00e9 de Pierre Chabrier\",\"type\":\"livraison\",\"prix\":132.0,\"lieu_depart\":\"Paris\",\"lieu_arrivee\":\"Paris\",\"colis\":\"Ch\\u00e8que\"}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(5, 4, '2025-06-14 18:54:55', 'Suppression de l\'enregistrement ANNONCES (ID: 1)', 'DELETE', 'ANNONCES', 1, '{\"titre\":\"Livraison de la dignit\\u00e9 de Pierre Chabrier\",\"type\":\"livraison\",\"statut\":\"active\"}', NULL, '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(6, 4, '2025-06-14 18:56:28', 'Création d\'un nouvel enregistrement ANNONCES_LIVRAISONS (ID: 2)', 'CREATE', 'ANNONCES_LIVRAISONS', 2, NULL, '{\"titre\":\"Rendre la dignit\\u00e9 de Pierre Chabrier\",\"type\":\"livraison\",\"prix\":132.0,\"lieu_depart\":\"Paris\",\"lieu_arrivee\":\"Paris\",\"colis\":\"Ch\\u00e8que\"}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(7, 4, '2025-06-15 12:09:56', 'Création d\'un nouvel enregistrement ANNONCES_TRAJETS (ID: 1)', 'CREATE', 'ANNONCES_TRAJETS', 1, NULL, '{\"titre\":\"Trajet veto\",\"type\":\"trajet\",\"prix\":15.0,\"lieu_depart\":\"Paris\",\"lieu_destination\":\"Paris\",\"nombre_passagers\":1}', '192.168.1.45', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(8, 4, '2025-06-15 12:09:57', 'Création d\'un nouvel enregistrement ANNONCES_TRAJETS (ID: 2)', 'CREATE', 'ANNONCES_TRAJETS', 2, NULL, '{\"titre\":\"Trajet veto\",\"type\":\"trajet\",\"prix\":15.0,\"lieu_depart\":\"Paris\",\"lieu_destination\":\"Paris\",\"nombre_passagers\":1}', '192.168.1.45', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(9, 4, '2025-06-15 12:09:57', 'Création d\'un nouvel enregistrement ANNONCES_TRAJETS (ID: 3)', 'CREATE', 'ANNONCES_TRAJETS', 3, NULL, '{\"titre\":\"Trajet veto\",\"type\":\"trajet\",\"prix\":15.0,\"lieu_depart\":\"Paris\",\"lieu_destination\":\"Paris\",\"nombre_passagers\":1}', '192.168.1.45', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(10, 4, '2025-06-15 12:09:58', 'Création d\'un nouvel enregistrement ANNONCES_TRAJETS (ID: 4)', 'CREATE', 'ANNONCES_TRAJETS', 4, NULL, '{\"titre\":\"Trajet veto\",\"type\":\"trajet\",\"prix\":15.0,\"lieu_depart\":\"Paris\",\"lieu_destination\":\"Paris\",\"nombre_passagers\":1}', '192.168.1.45', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(11, 4, '2025-06-15 12:10:03', 'Suppression de l\'enregistrement ANNONCES (ID: 5)', 'DELETE', 'ANNONCES', 5, '{\"titre\":\"Trajet veto\",\"type\":\"trajet\",\"statut\":\"active\"}', NULL, '192.168.1.45', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(12, 4, '2025-06-15 12:10:04', 'Suppression de l\'enregistrement ANNONCES (ID: 6)', 'DELETE', 'ANNONCES', 6, '{\"titre\":\"Trajet veto\",\"type\":\"trajet\",\"statut\":\"active\"}', NULL, '192.168.1.45', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(13, 4, '2025-06-15 12:10:09', 'Suppression de l\'enregistrement ANNONCES (ID: 4)', 'DELETE', 'ANNONCES', 4, '{\"titre\":\"Trajet veto\",\"type\":\"trajet\",\"statut\":\"active\"}', NULL, '192.168.1.45', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(14, 4, '2025-06-15 19:23:24', 'Modification de l\'enregistrement ANNONCES_LIVRAISONS (ID: 2)', 'UPDATE', 'ANNONCES_LIVRAISONS', 2, '{\"titre\":\"Rendre la dignit\\u00e9 de Pierre Chabrier\",\"description\":\"Il est important de la lui rendre, car sans elle la RaceBox risque de s\'\\u00e9crouler\",\"prix\":132.0,\"lieu_depart\":1,\"lieu_arrivee\":2,\"colis\":1}', '{\"titre\":\"Rendre la dignit\\u00e9 de Pierre Chabrier !\",\"description\":\"Il est important de la lui rendre, car sans elle la RaceBox risque de s\'\\u00e9crouler\",\"prix\":132.0,\"lieu_depart\":1,\"lieu_arrivee\":2,\"colis\":1}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(15, 1, '2025-06-15 19:33:59', 'Modification de l\'enregistrement USERS (ID: 1)', 'UPDATE', 'USERS', 1, '{\"email\":\"mr.elattar.hicham@gmail.com\",\"nom\":\"El Attar\",\"prenom\":\"Ahmed\",\"date_naissance\":\"2004-03-20\"}', '{\"email\":\"mr.elattar.hicham@gmail.com\",\"nom\":\"El Attar\",\"prenom\":\"Ahmed\",\"date_naissance\":\"2004-03-20\",\"particulier\":{\"ville_habituelle\":null,\"code_postal\":null}}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(16, 1, '2025-06-15 19:40:13', 'Modification de l\'enregistrement USERS (ID: 1)', 'UPDATE', 'USERS', 1, '{\"email\":\"mr.elattar.hicham@gmail.com\",\"nom\":\"El Attar\",\"prenom\":\"Ahmed\",\"date_naissance\":\"2004-03-20\"}', '{\"email\":\"mr.elattar.hicham@gmail.com\",\"nom\":\"El Attar\",\"prenom\":\"Ahmed\",\"date_naissance\":\"2004-03-20\",\"particulier\":{\"ville_habituelle\":null,\"code_postal\":null}}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(17, 1, '2025-06-15 19:51:30', 'Modification de l\'enregistrement USERS (ID: 1)', 'UPDATE', 'USERS', 1, '{\"email\":\"mr.elattar.hicham@gmail.com\",\"nom\":\"El Attar\",\"prenom\":\"Ahmed\",\"date_naissance\":\"2004-03-20\"}', '{\"email\":\"mr.elattar.hicham@gmail.com\",\"nom\":\"El Attar\",\"prenom\":\"Ahmed\",\"date_naissance\":\"2004-03-20\",\"particulier\":{\"ville_habituelle\":null,\"code_postal\":null}}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(18, 1, '2025-06-15 19:51:41', 'Modification de l\'enregistrement USERS (ID: 1)', 'UPDATE', 'USERS', 1, '{\"email\":\"mr.elattar.hicham@gmail.com\",\"nom\":\"El Attar\",\"prenom\":\"Ahmed\",\"date_naissance\":\"2004-03-20\"}', '{\"email\":\"mr.elattar.hicham@gmail.com\",\"nom\":\"El Attar\",\"prenom\":\"Ahmed\",\"date_naissance\":\"2004-03-20\",\"particulier\":{\"ville_habituelle\":null,\"code_postal\":null}}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(19, 1, '2025-06-15 19:55:01', 'Modification de l\'enregistrement USERS (ID: 1)', 'UPDATE', 'USERS', 1, '{\"email\":\"mr.elattar.hicham@gmail.com\",\"nom\":\"El Attar\",\"prenom\":\"Ahmed\",\"date_naissance\":\"2004-03-20\"}', '{\"email\":\"mr.elattar.hicham@gmail.com\",\"nom\":\"El Attar\",\"prenom\":\"Ahmed\",\"date_naissance\":\"2004-03-20\",\"particulier\":{\"ville_habituelle\":null,\"code_postal\":null}}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(20, 1, '2025-06-15 20:00:05', 'Modification de l\'enregistrement USERS (ID: 1)', 'UPDATE', 'USERS', 1, '{\"email\":\"mr.elattar.hicham@gmail.com\",\"nom\":\"El Attar\",\"prenom\":\"Ahmed\",\"date_naissance\":\"2004-03-20\"}', '{\"email\":\"mr.elattar.hicham@gmail.com\",\"nom\":\"El Attar\",\"prenom\":\"Ahmed\",\"date_naissance\":\"2004-03-20\",\"particulier\":{\"ville_habituelle\":null,\"code_postal\":null}}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(21, 1, '2025-06-15 20:08:51', 'Modification de l\'enregistrement USERS (ID: 1)', 'UPDATE', 'USERS', 1, '{\"password_changed\":false}', '{\"password_changed\":true,\"changed_at\":\"2025-06-15 20:08:51\"}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(22, 1, '2025-06-15 20:11:31', 'Modification de l\'enregistrement USERS (ID: 1)', 'UPDATE', 'USERS', 1, '{\"password_changed\":false}', '{\"password_changed\":true,\"changed_at\":\"2025-06-15 20:11:31\"}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(23, 4, '2025-06-15 20:43:31', 'Création d\'un nouvel enregistrement TYPESPRESTATION (ID: 1)', 'CREATE', 'TYPESPRESTATION', 1, NULL, '{\"nom\":\"\\u00c9lectricit\\u00e9\",\"description\":\"J\'aimerais qu\'on me change mon ampoule, elle est trop orange pour moi\"}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(24, 4, '2025-06-15 20:44:23', 'Création d\'un nouvel enregistrement ANNONCES_PRESTATAIRE (ID: 1)', 'CREATE', 'ANNONCES_PRESTATAIRE', 1, NULL, '{\"titre\":\"Changer mon ampoule\",\"type\":\"prestation\",\"prix\":13.99,\"lieu\":\"Paris\",\"type_prestation\":\"\\u00c9lectricit\\u00e9\"}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(25, 1, '2025-06-16 20:08:21', 'Création d\'un nouvel enregistrement TYPESPRESTATION (ID: 2)', 'CREATE', 'TYPESPRESTATION', 2, NULL, '{\"nom\":\"Plomberie\",\"description\":\"Tout ce qui est en rapport avec la plomberie :)\"}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36'),
(26, 1, '2025-06-16 20:08:52', 'Création d\'un nouvel enregistrement ANNONCES_PRESTATAIRE (ID: 2)', 'CREATE', 'ANNONCES_PRESTATAIRE', 2, NULL, '{\"titre\":\"Plomberie urgent !\",\"type\":\"prestation\",\"prix\":25.0,\"lieu\":\"Paris\",\"type_prestation\":\"Plomberie\"}', '192.168.1.253', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36');

-- --------------------------------------------------------

--
-- Structure de la table `messenger_messages`
--

CREATE TABLE `messenger_messages` (
  `id` bigint(20) NOT NULL,
  `body` longtext NOT NULL,
  `headers` longtext NOT NULL,
  `queue_name` varchar(190) NOT NULL,
  `created_at` datetime NOT NULL COMMENT '(DC2Type:datetime_immutable)',
  `available_at` datetime NOT NULL COMMENT '(DC2Type:datetime_immutable)',
  `delivered_at` datetime DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `motifban`
--

CREATE TABLE `motifban` (
  `id` int(11) NOT NULL,
  `titre` varchar(255) NOT NULL,
  `ddescription` longtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `order`
--

CREATE TABLE `order` (
  `id` int(11) NOT NULL,
  `nom` varchar(255) NOT NULL,
  `prenom` varchar(255) NOT NULL,
  `telephone` varchar(20) NOT NULL,
  `adresse_livraison` varchar(255) DEFAULT NULL,
  `point_relais` varchar(10) DEFAULT NULL,
  `disponibilites` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT '(DC2Type:json)' CHECK (json_valid(`disponibilites`)),
  `instructions_client` longtext DEFAULT NULL,
  `type_colis` varchar(3) NOT NULL,
  `poids_colis` varchar(10) NOT NULL,
  `nom_expediteur` varchar(255) NOT NULL,
  `prenom_expediteur` varchar(255) NOT NULL,
  `telephone_expediteur` varchar(20) NOT NULL,
  `adresse_expediteur` varchar(255) NOT NULL,
  `instructions_expediteur` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `paiements`
--

CREATE TABLE `paiements` (
  `id` int(11) NOT NULL,
  `emetteur_id` int(11) NOT NULL,
  `destinataire_id` int(11) NOT NULL,
  `timestamp` datetime NOT NULL,
  `montant` double NOT NULL,
  `raison` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `particulier`
--

CREATE TABLE `particulier` (
  `id` int(11) NOT NULL,
  `compte_id` int(11) NOT NULL,
  `ville_habituelle` varchar(255) DEFAULT NULL,
  `code_postal` varchar(5) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `particulier`
--

INSERT INTO `particulier` (`id`, `compte_id`, `ville_habituelle`, `code_postal`) VALUES
(1, 4, 'Paris', '75000'),
(2, 1, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `prestataire`
--

CREATE TABLE `prestataire` (
  `id` int(11) NOT NULL,
  `compte_id` int(11) NOT NULL,
  `note_moyenne` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `prestataire`
--

INSERT INTO `prestataire` (`id`, `compte_id`, `note_moyenne`) VALUES
(1, 4, 4.5);

-- --------------------------------------------------------

--
-- Structure de la table `prestations`
--

CREATE TABLE `prestations` (
  `id` int(11) NOT NULL,
  `annonce_prestation_parent_id` int(11) NOT NULL,
  `note` double DEFAULT NULL,
  `commentaire` longtext DEFAULT NULL,
  `date_heure_rdv` datetime NOT NULL,
  `duree_prevu` time NOT NULL,
  `id_prestataire_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `prestations`
--

INSERT INTO `prestations` (`id`, `annonce_prestation_parent_id`, `note`, `commentaire`, `date_heure_rdv`, `duree_prevu`, `id_prestataire_id`) VALUES
(1, 2, NULL, NULL, '2025-06-23 21:17:00', '01:00:00', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `statutlivraison`
--

CREATE TABLE `statutlivraison` (
  `id` int(11) NOT NULL,
  `livraison_parent_id` int(11) NOT NULL,
  `next_hop_id` int(11) NOT NULL,
  `timestamp_fin_statut` datetime DEFAULT NULL,
  `message` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `trajets`
--

CREATE TABLE `trajets` (
  `id` int(11) NOT NULL,
  `transporteur_id` int(11) NOT NULL,
  `annonce_trajet_id` int(11) NOT NULL,
  `date_heure_debut` datetime NOT NULL,
  `duree_prevu` time DEFAULT NULL,
  `duree_totale` time DEFAULT NULL,
  `note` double DEFAULT NULL,
  `commentaire` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `typesprestation`
--

CREATE TABLE `typesprestation` (
  `id` int(11) NOT NULL,
  `nom` varchar(255) NOT NULL,
  `description` longtext NOT NULL,
  `compte_submit_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `typesprestation`
--

INSERT INTO `typesprestation` (`id`, `nom`, `description`, `compte_submit_id`) VALUES
(1, 'Électricité', 'J\'aimerais qu\'on me change mon ampoule, elle est trop orange pour moi', NULL),
(2, 'Plomberie', 'Tout ce qui est en rapport avec la plomberie :)', 1);

-- --------------------------------------------------------

--
-- Structure de la table `validations`
--

CREATE TABLE `validations` (
  `id` int(11) NOT NULL,
  `compte_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `timestamp` datetime NOT NULL COMMENT '(DC2Type:datetime_immutable)',
  `commentaire` varchar(255) NOT NULL,
  `active` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_880E0D76F2C56620` (`compte_id`);

--
-- Index pour la table `annonces`
--
ALTER TABLE `annonces`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_CB988C6F60BB6FE6` (`auteur_id`),
  ADD KEY `IDX_CB988C6F5C0FD802` (`lieu_depart_connu_id`);

--
-- Index pour la table `annonceslivraisons`
--
ALTER TABLE `annonceslivraisons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_45206F275D21E2` (`annonce_parent_id`),
  ADD KEY `IDX_45206F2BF9A3FF6` (`lieu_arrivee_id`),
  ADD KEY `IDX_45206F24D268D70` (`colis_id`);

--
-- Index pour la table `annoncesprestataire`
--
ALTER TABLE `annoncesprestataire`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_93654B675D21E2` (`annonce_parent_id`),
  ADD KEY `IDX_93654B6EE9D6E0` (`type_presta_id`);

--
-- Index pour la table `annoncestrajets`
--
ALTER TABLE `annoncestrajets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_AB9DB6D075D21E2` (`annonce_parent_id`),
  ADD KEY `IDX_AB9DB6D0E637792C` (`lieu_destination_id`);

--
-- Index pour la table `bannissement`
--
ALTER TABLE `bannissement`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_906F3098F2C56620` (`compte_id`),
  ADD KEY `IDX_906F3098D0EEB819` (`motif_id`),
  ADD KEY `IDX_906F3098642B8210` (`admin_id`);

--
-- Index pour la table `casier`
--
ALTER TABLE `casier`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_3FDF2856AB213CC` (`lieu_id`);

--
-- Index pour la table `codecasier`
--
ALTER TABLE `codecasier`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_65900755643911C6` (`casier_id`),
  ADD KEY `IDX_65900755F6203804` (`statut_id`);

--
-- Index pour la table `colis`
--
ALTER TABLE `colis`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_470BDFF9492535E5` (`compte_submit_id`);

--
-- Index pour la table `commercant`
--
ALTER TABLE `commercant`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_ECB4268FF2C56620` (`compte_id`);

--
-- Index pour la table `compte`
--
ALTER TABLE `compte`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `contrats`
--
ALTER TABLE `contrats`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_7268396CF2C56620` (`compte_id`);

--
-- Index pour la table `doctrine_migration_versions`
--
ALTER TABLE `doctrine_migration_versions`
  ADD PRIMARY KEY (`version`);

--
-- Index pour la table `evenement`
--
ALTER TABLE `evenement`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_B26681EF2C56620` (`compte_id`),
  ADD KEY `IDX_B26681E8805AB2F` (`annonce_id`);

--
-- Index pour la table `lieustockage`
--
ALTER TABLE `lieustockage`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_5F706D0E6AB213CC` (`lieu_id`);

--
-- Index pour la table `lieuxconnu`
--
ALTER TABLE `lieuxconnu`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_3D34AAF0492535E5` (`compte_submit_id`);

--
-- Index pour la table `livraison`
--
ALTER TABLE `livraison`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `livraisons`
--
ALTER TABLE `livraisons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_96A0CE6168430882` (`annonce_livraison_id`),
  ADD KEY `IDX_96A0CE61F8646701` (`livreur_id`);

--
-- Index pour la table `livreur`
--
ALTER TABLE `livreur`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_EB7A4E6DF2C56620` (`compte_id`);

--
-- Index pour la table `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_F08FC65CF2C56620` (`compte_id`);

--
-- Index pour la table `messenger_messages`
--
ALTER TABLE `messenger_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_75EA56E0FB7336F0` (`queue_name`),
  ADD KEY `IDX_75EA56E0E3BD61CE` (`available_at`),
  ADD KEY `IDX_75EA56E016BA31DB` (`delivered_at`);

--
-- Index pour la table `motifban`
--
ALTER TABLE `motifban`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `order`
--
ALTER TABLE `order`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `paiements`
--
ALTER TABLE `paiements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_E1B02E1279E92E8C` (`emetteur_id`),
  ADD KEY `IDX_E1B02E12A4F84F6E` (`destinataire_id`);

--
-- Index pour la table `particulier`
--
ALTER TABLE `particulier`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_6CC4D4F3F2C56620` (`compte_id`);

--
-- Index pour la table `prestataire`
--
ALTER TABLE `prestataire`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_60A26480F2C56620` (`compte_id`);

--
-- Index pour la table `prestations`
--
ALTER TABLE `prestations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_B338D8D1BA14559E` (`annonce_prestation_parent_id`),
  ADD KEY `IDX_B338D8D1835B0FB1` (`id_prestataire_id`);

--
-- Index pour la table `statutlivraison`
--
ALTER TABLE `statutlivraison`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_F7CA66DE8FBBCFFC` (`livraison_parent_id`),
  ADD KEY `IDX_F7CA66DEE5ED750A` (`next_hop_id`);

--
-- Index pour la table `trajets`
--
ALTER TABLE `trajets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_FF2B5BA9783543B1` (`annonce_trajet_id`),
  ADD KEY `IDX_FF2B5BA997C86FA4` (`transporteur_id`);

--
-- Index pour la table `typesprestation`
--
ALTER TABLE `typesprestation`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_C04D4498492535E5` (`compte_submit_id`);

--
-- Index pour la table `validations`
--
ALTER TABLE `validations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_B1122F0FF2C56620` (`compte_id`),
  ADD KEY `IDX_B1122F0F642B8210` (`admin_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `annonces`
--
ALTER TABLE `annonces`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `annonceslivraisons`
--
ALTER TABLE `annonceslivraisons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `annoncesprestataire`
--
ALTER TABLE `annoncesprestataire`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `annoncestrajets`
--
ALTER TABLE `annoncestrajets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `bannissement`
--
ALTER TABLE `bannissement`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `casier`
--
ALTER TABLE `casier`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `codecasier`
--
ALTER TABLE `codecasier`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `colis`
--
ALTER TABLE `colis`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `commercant`
--
ALTER TABLE `commercant`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `compte`
--
ALTER TABLE `compte`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `contrats`
--
ALTER TABLE `contrats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `evenement`
--
ALTER TABLE `evenement`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `lieustockage`
--
ALTER TABLE `lieustockage`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `lieuxconnu`
--
ALTER TABLE `lieuxconnu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `livraison`
--
ALTER TABLE `livraison`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `livraisons`
--
ALTER TABLE `livraisons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `livreur`
--
ALTER TABLE `livreur`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT pour la table `messenger_messages`
--
ALTER TABLE `messenger_messages`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `motifban`
--
ALTER TABLE `motifban`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `order`
--
ALTER TABLE `order`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `paiements`
--
ALTER TABLE `paiements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `particulier`
--
ALTER TABLE `particulier`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `prestataire`
--
ALTER TABLE `prestataire`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `prestations`
--
ALTER TABLE `prestations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `statutlivraison`
--
ALTER TABLE `statutlivraison`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `trajets`
--
ALTER TABLE `trajets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `typesprestation`
--
ALTER TABLE `typesprestation`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `validations`
--
ALTER TABLE `validations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `admin`
--
ALTER TABLE `admin`
  ADD CONSTRAINT `FK_880E0D76F2C56620` FOREIGN KEY (`compte_id`) REFERENCES `compte` (`id`);

--
-- Contraintes pour la table `annonces`
--
ALTER TABLE `annonces`
  ADD CONSTRAINT `FK_CB988C6F5C0FD802` FOREIGN KEY (`lieu_depart_connu_id`) REFERENCES `lieuxconnu` (`id`),
  ADD CONSTRAINT `FK_CB988C6F60BB6FE6` FOREIGN KEY (`auteur_id`) REFERENCES `compte` (`id`);

--
-- Contraintes pour la table `annonceslivraisons`
--
ALTER TABLE `annonceslivraisons`
  ADD CONSTRAINT `FK_45206F24D268D70` FOREIGN KEY (`colis_id`) REFERENCES `colis` (`id`),
  ADD CONSTRAINT `FK_45206F275D21E2` FOREIGN KEY (`annonce_parent_id`) REFERENCES `annonces` (`id`),
  ADD CONSTRAINT `FK_45206F2BF9A3FF6` FOREIGN KEY (`lieu_arrivee_id`) REFERENCES `lieuxconnu` (`id`);

--
-- Contraintes pour la table `annoncesprestataire`
--
ALTER TABLE `annoncesprestataire`
  ADD CONSTRAINT `FK_93654B675D21E2` FOREIGN KEY (`annonce_parent_id`) REFERENCES `annonces` (`id`),
  ADD CONSTRAINT `FK_93654B6EE9D6E0` FOREIGN KEY (`type_presta_id`) REFERENCES `typesprestation` (`id`);

--
-- Contraintes pour la table `annoncestrajets`
--
ALTER TABLE `annoncestrajets`
  ADD CONSTRAINT `FK_AB9DB6D075D21E2` FOREIGN KEY (`annonce_parent_id`) REFERENCES `annonces` (`id`),
  ADD CONSTRAINT `FK_AB9DB6D0E637792C` FOREIGN KEY (`lieu_destination_id`) REFERENCES `lieuxconnu` (`id`);

--
-- Contraintes pour la table `bannissement`
--
ALTER TABLE `bannissement`
  ADD CONSTRAINT `FK_906F3098642B8210` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`id`),
  ADD CONSTRAINT `FK_906F3098D0EEB819` FOREIGN KEY (`motif_id`) REFERENCES `motifban` (`id`),
  ADD CONSTRAINT `FK_906F3098F2C56620` FOREIGN KEY (`compte_id`) REFERENCES `compte` (`id`);

--
-- Contraintes pour la table `casier`
--
ALTER TABLE `casier`
  ADD CONSTRAINT `FK_3FDF2856AB213CC` FOREIGN KEY (`lieu_id`) REFERENCES `lieustockage` (`id`);

--
-- Contraintes pour la table `codecasier`
--
ALTER TABLE `codecasier`
  ADD CONSTRAINT `FK_65900755643911C6` FOREIGN KEY (`casier_id`) REFERENCES `casier` (`id`),
  ADD CONSTRAINT `FK_65900755F6203804` FOREIGN KEY (`statut_id`) REFERENCES `statutlivraison` (`id`);

--
-- Contraintes pour la table `colis`
--
ALTER TABLE `colis`
  ADD CONSTRAINT `FK_470BDFF9492535E5` FOREIGN KEY (`compte_submit_id`) REFERENCES `compte` (`id`);

--
-- Contraintes pour la table `commercant`
--
ALTER TABLE `commercant`
  ADD CONSTRAINT `FK_ECB4268FF2C56620` FOREIGN KEY (`compte_id`) REFERENCES `compte` (`id`);

--
-- Contraintes pour la table `contrats`
--
ALTER TABLE `contrats`
  ADD CONSTRAINT `FK_7268396CF2C56620` FOREIGN KEY (`compte_id`) REFERENCES `compte` (`id`);

--
-- Contraintes pour la table `evenement`
--
ALTER TABLE `evenement`
  ADD CONSTRAINT `FK_B26681E8805AB2F` FOREIGN KEY (`annonce_id`) REFERENCES `annonces` (`id`),
  ADD CONSTRAINT `FK_B26681EF2C56620` FOREIGN KEY (`compte_id`) REFERENCES `compte` (`id`);

--
-- Contraintes pour la table `lieustockage`
--
ALTER TABLE `lieustockage`
  ADD CONSTRAINT `FK_5F706D0E6AB213CC` FOREIGN KEY (`lieu_id`) REFERENCES `lieustockage` (`id`);

--
-- Contraintes pour la table `lieuxconnu`
--
ALTER TABLE `lieuxconnu`
  ADD CONSTRAINT `FK_3D34AAF0492535E5` FOREIGN KEY (`compte_submit_id`) REFERENCES `compte` (`id`);

--
-- Contraintes pour la table `livraisons`
--
ALTER TABLE `livraisons`
  ADD CONSTRAINT `FK_96A0CE6168430882` FOREIGN KEY (`annonce_livraison_id`) REFERENCES `annonceslivraisons` (`id`),
  ADD CONSTRAINT `FK_96A0CE61F8646701` FOREIGN KEY (`livreur_id`) REFERENCES `livreur` (`id`);

--
-- Contraintes pour la table `livreur`
--
ALTER TABLE `livreur`
  ADD CONSTRAINT `FK_EB7A4E6DF2C56620` FOREIGN KEY (`compte_id`) REFERENCES `compte` (`id`);

--
-- Contraintes pour la table `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `FK_F08FC65CF2C56620` FOREIGN KEY (`compte_id`) REFERENCES `compte` (`id`);

--
-- Contraintes pour la table `paiements`
--
ALTER TABLE `paiements`
  ADD CONSTRAINT `FK_E1B02E1279E92E8C` FOREIGN KEY (`emetteur_id`) REFERENCES `compte` (`id`),
  ADD CONSTRAINT `FK_E1B02E12A4F84F6E` FOREIGN KEY (`destinataire_id`) REFERENCES `compte` (`id`);

--
-- Contraintes pour la table `particulier`
--
ALTER TABLE `particulier`
  ADD CONSTRAINT `FK_6CC4D4F3F2C56620` FOREIGN KEY (`compte_id`) REFERENCES `compte` (`id`);

--
-- Contraintes pour la table `prestataire`
--
ALTER TABLE `prestataire`
  ADD CONSTRAINT `FK_60A26480F2C56620` FOREIGN KEY (`compte_id`) REFERENCES `compte` (`id`);

--
-- Contraintes pour la table `prestations`
--
ALTER TABLE `prestations`
  ADD CONSTRAINT `FK_B338D8D1835B0FB1` FOREIGN KEY (`id_prestataire_id`) REFERENCES `prestataire` (`id`),
  ADD CONSTRAINT `FK_B338D8D1BA14559E` FOREIGN KEY (`annonce_prestation_parent_id`) REFERENCES `annoncesprestataire` (`id`);

--
-- Contraintes pour la table `statutlivraison`
--
ALTER TABLE `statutlivraison`
  ADD CONSTRAINT `FK_F7CA66DE8FBBCFFC` FOREIGN KEY (`livraison_parent_id`) REFERENCES `livraisons` (`id`),
  ADD CONSTRAINT `FK_F7CA66DEE5ED750A` FOREIGN KEY (`next_hop_id`) REFERENCES `lieuxconnu` (`id`);

--
-- Contraintes pour la table `trajets`
--
ALTER TABLE `trajets`
  ADD CONSTRAINT `FK_FF2B5BA9783543B1` FOREIGN KEY (`annonce_trajet_id`) REFERENCES `annoncestrajets` (`id`),
  ADD CONSTRAINT `FK_FF2B5BA997C86FA4` FOREIGN KEY (`transporteur_id`) REFERENCES `livreur` (`id`);

--
-- Contraintes pour la table `typesprestation`
--
ALTER TABLE `typesprestation`
  ADD CONSTRAINT `FK_C04D4498492535E5` FOREIGN KEY (`compte_submit_id`) REFERENCES `compte` (`id`);

--
-- Contraintes pour la table `validations`
--
ALTER TABLE `validations`
  ADD CONSTRAINT `FK_B1122F0F642B8210` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`id`),
  ADD CONSTRAINT `FK_B1122F0FF2C56620` FOREIGN KEY (`compte_id`) REFERENCES `compte` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
