-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : sam. 29 nov. 2025 à 12:06
-- Version du serveur : 9.1.0
-- Version de PHP : 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `gestion_clinique`
--

-- --------------------------------------------------------

--
-- Structure de la table `avis`
--

DROP TABLE IF EXISTS `avis`;
CREATE TABLE IF NOT EXISTS `avis` (
  `id` int NOT NULL AUTO_INCREMENT,
  `patient_id` int NOT NULL,
  `medecin_id` int DEFAULT NULL,
  `note` text NOT NULL,
  `evaluation` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  KEY `medecin_id` (`medecin_id`),
  KEY `idx_created` (`created_at`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `avis`
--

INSERT INTO `avis` (`id`, `patient_id`, `medecin_id`, `note`, `evaluation`, `created_at`) VALUES
(1, 1, 1, 'Excellent médecin, très professionnel et à l\'écoute. Les explications étaient claires et rassurantes.', 5, '2025-11-11 22:23:44'),
(2, 2, 2, 'Très bonne prise en charge de mon enfant. La pédiatre est douce et patiente.', 5, '2025-11-11 22:23:44'),
(3, 3, 3, 'Dentiste compétent, soins sans douleur. Je recommande vivement!', 4, '2025-11-11 22:23:44'),
(4, 4, 4, 'Bonne consultation, diagnostic précis. Traitement efficace.', 4, '2025-11-11 22:23:44'),
(5, 5, NULL, 'Clinique propre et bien organisée. Personnel accueillant. Temps d\'attente raisonnable.', 5, '2025-11-11 22:23:44'),
(6, 6, 6, 'Excellente gynécologue, très professionnelle et bienveillante.', 5, '2025-11-11 22:23:44');

-- --------------------------------------------------------

--
-- Structure de la table `consultations`
--

DROP TABLE IF EXISTS `consultations`;
CREATE TABLE IF NOT EXISTS `consultations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `patient_id` int NOT NULL,
  `medecin_id` int NOT NULL,
  `rendezvous_id` int DEFAULT NULL,
  `date` date NOT NULL,
  `heure` time NOT NULL,
  `motif` text,
  `diagnostic` text,
  `traitement` text,
  `ordonnance` text,
  `examens_demandes` text,
  `observations` text,
  `montant` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `medecin_id` (`medecin_id`),
  KEY `rendezvous_id` (`rendezvous_id`),
  KEY `idx_date` (`date`),
  KEY `idx_patient` (`patient_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `consultations`
--

INSERT INTO `consultations` (`id`, `patient_id`, `medecin_id`, `rendezvous_id`, `date`, `heure`, `motif`, `diagnostic`, `traitement`, `ordonnance`, `examens_demandes`, `observations`, `montant`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, '2025-10-12', '10:00:00', 'Douleurs thoraciques', 'Angine de poitrine légère', 'Repos, médicaments anticoagulants, suivi dans 2 semaines', NULL, NULL, NULL, 80.00, '2025-11-11 22:23:44', '2025-11-11 22:23:44'),
(2, 2, 2, NULL, '2025-10-27', '11:30:00', 'Fièvre et toux', 'Grippe saisonnière', 'Paracétamol, repos, hydratation', NULL, NULL, NULL, 60.00, '2025-11-11 22:23:44', '2025-11-11 22:23:44'),
(3, 3, 3, NULL, '2025-11-04', '15:00:00', 'Carie dentaire', 'Carie sur molaire inférieure', 'Plombage réalisé, hygiène dentaire renforcée', NULL, NULL, NULL, 50.00, '2025-11-11 22:23:44', '2025-11-11 22:23:44'),
(4, 15, 29, NULL, '2024-12-14', '11:59:00', '', 'crise cardiaque', '', NULL, NULL, '', 70.00, '2025-11-29 12:00:14', '2025-11-29 12:00:14'),
(5, 1, 10, NULL, '2020-10-10', '12:00:00', '', 'mal a dent', '', NULL, NULL, '', 80.00, '2025-11-29 12:00:42', '2025-11-29 12:00:42'),
(6, 13, 9, NULL, '2025-08-12', '12:05:00', '', 'mal a gorge', '', NULL, NULL, '', 80.00, '2025-11-29 12:05:58', '2025-11-29 12:05:58');

-- --------------------------------------------------------

--
-- Structure de la table `medecins`
--

DROP TABLE IF EXISTS `medecins`;
CREATE TABLE IF NOT EXISTS `medecins` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `specialite` varchar(100) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `adresse` text,
  `disponibilite` text,
  `tarif_consultation` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_specialite` (`specialite`),
  KEY `idx_nom` (`nom`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `medecins`
--

INSERT INTO `medecins` (`id`, `user_id`, `nom`, `prenom`, `specialite`, `telephone`, `email`, `adresse`, `disponibilite`, `tarif_consultation`, `created_at`, `updated_at`) VALUES
(1, 2, 'Ben Ali', 'Mohamed', 'Cardiologie', '71234567', 'benali@clinique.com', NULL, 'Lundi - Vendredi: 9h-17h', 80.00, '2025-11-11 22:23:44', '2025-11-22 07:12:47'),
(2, 3, 'Trabelsi', 'Fatma', 'Pédiatrie', '71234568', 'trabelsi@clinique.com', NULL, 'Lundi - Samedi: 8h-14h', 60.00, '2025-11-11 22:23:44', '2025-11-22 07:12:47'),
(3, 4, 'Bouazizi', 'Ahmed', 'Dentiste', '71234569', 'bouazizi@clinique.com', NULL, 'Mardi - Samedi: 10h-18h', 50.00, '2025-11-11 22:23:44', '2025-11-22 07:12:47'),
(4, 8, 'Khalil', 'Leila', 'Dermatologie', '71234570', 'khalil@clinique.com', NULL, 'Lundi - Jeudi: 9h-16h', 70.00, '2025-11-11 22:23:44', '2025-11-23 12:40:47'),
(5, 9, 'Mansour', 'Karim', 'Orthopédie', '71234571', 'mansour@clinique.com', NULL, 'Lundi - Vendredi: 8h-15h', 90.00, '2025-11-11 22:23:44', '2025-11-23 12:40:47'),
(6, 10, 'Gharbi', 'Samia', 'Gynécologie', '71234572', 'gharbi@clinique.com', NULL, 'Lundi - Vendredi: 9h-17h', 85.00, '2025-11-11 22:23:44', '2025-11-23 12:40:47'),
(7, 11, 'Sassi', 'Nabil', 'Ophtalmologie', '71234573', 'sassi@clinique.com', NULL, 'Mardi - Samedi: 9h-16h', 75.00, '2025-11-11 22:23:44', '2025-11-23 12:40:47'),
(8, 17, 'karwi', 'ahmed', 'ORL', '52689471', 'karwiahmed@gmail.com', 'Tunisie', '', 80.00, '2025-11-23 12:43:43', '2025-11-23 12:43:43'),
(9, 18, 'ayari', 'mustapha', 'Médecine Générale', '96587412', 'ayarimustapha78@gmail.com', 'jandouba', 'mardi 10h-15h\r\nmercredi 8:30h-15.30h\r\nvendredi 8h-18h', 90.00, '2025-11-29 10:49:42', '2025-11-29 10:49:42'),
(10, 19, 'Ben Amor', 'achraf', 'Dentiste', '38459687', 'benamorachra@gmail.com', 'mestir', '', 75.00, '2025-11-29 10:50:51', '2025-11-29 10:50:51'),
(11, 20, 'charki', 'chawki', 'Psychiatrie', '58947632', 'charkichawki32@gmail.com', 'bizerte', '', 45.00, '2025-11-29 10:52:02', '2025-11-29 10:52:02'),
(12, 21, 'ben salem', 'arwa', 'Pédiatrie', '98523146', 'bensalemarwa78@gmail.com', 'gafsa', 'samedi:8h-13h', 65.00, '2025-11-29 10:53:33', '2025-11-29 10:53:33'),
(13, 22, 'bahrini', 'alma', 'Dermatologie', '39487523', 'bahrinialma11@gmail.com', 'siliana', 'lundi:8h-5h\r\nmardi:9h-14h\r\nmercredi:9h-15h', 60.00, '2025-11-29 10:55:53', '2025-11-29 10:55:53'),
(14, 23, 'lamin', 'slimen', 'Pédiatrie', '56987142', 'laminslimen48@gmail.com', 'Tunis', 'jeudi:15h-16h\r\nsamedi:8h-14h', 75.00, '2025-11-29 10:57:20', '2025-11-29 10:57:20'),
(15, 24, 'bousalem', 'tahe', 'Neurologie', '23547850', 'bousalemtahe25@gmail.com', 'bizerte', 'jeudi:9h-16h\r\nvendredi:15h-17h\r\nsamedi:10h-14h', 50.00, '2025-11-29 10:58:43', '2025-11-29 10:58:43'),
(16, 25, 'cherif', 'emna', 'Neurologie', '94100266', 'cherifcherif@gmailcom', 'sousse', '', 55.00, '2025-11-29 10:59:28', '2025-11-29 10:59:28'),
(17, 26, 'ben abes', 'malek', 'Neurologie', '98457632', 'benabesmalek3@gmail.com', 'gabes', 'vendredi:8h-15h\r\nsamedi:10h-14h', 60.00, '2025-11-29 11:00:50', '2025-11-29 11:00:50'),
(18, 27, 'marweni', 'chaima', 'ORL', '96320140', 'marwenichaima22@gmail.com', 'tatouin', '', 75.00, '2025-11-29 11:01:59', '2025-11-29 11:01:59'),
(19, 28, 'arbi', 'oussama', 'Radiologie', '98654123', 'arbioussama@gmail.com', 'Tunis', 'jeudi:8h-15h\r\nvendredi:9h-16h\r\n', 80.00, '2025-11-29 11:30:02', '2025-11-29 11:30:02'),
(20, 29, 'dridi', 'mariem', 'Radiologie', '93200144', 'dridimariem6@gmail.com', 'ariana', 'mardi:16h-18h\r\nmerrdi:8h-12h\r\njeudi:9h-17h', 58.00, '2025-11-29 11:31:26', '2025-11-29 11:31:26'),
(21, 30, 'wardi', 'youssef', 'Radiologie', '25144789', 'wardiyoussef@gmail.com', 'sidi thabet', 'jeudi:8h-17h\r\nvendredi:9h-18h', 90.00, '2025-11-29 11:32:39', '2025-11-29 11:32:39'),
(22, 31, 'ghazweni', 'ela', 'Radiologie', '578966666', 'ghazweniela11@gmail.com', 'ras jbal', 'lundi:8h-15h\r\nmardi:10h-15h', 45.00, '2025-11-29 11:33:53', '2025-11-29 11:33:53'),
(23, 32, 'dhahbi', 'lina', 'Ophtalmologie', '56987410', 'dhahbilina@gmail.com', 'metline', 'lundi:8h-15h\r\nvendredi:16h-18h', 45.00, '2025-11-29 11:37:36', '2025-11-29 11:37:36'),
(24, 33, 'khassiba', 'slim', 'Ophtalmologie', '20136148', 'khassibaslim@gmail.com', 'tunis', '', 85.00, '2025-11-29 11:38:16', '2025-11-29 11:38:16'),
(25, 34, 'lahouel', 'samira', 'Ophtalmologie', '56477896', 'lahouelsamira47@gmail.com', 'manzel bourguiba', 'mercredi:9h-18h\r\njeudi:9h-14h\r\nsamedi:8h-14h', 50.00, '2025-11-29 11:39:28', '2025-11-29 11:39:28'),
(26, 36, 'cherif', 'rjab', 'Médecine Générale', '56987444', 'cherifrjab@gmail.com', 'bizerte', '', 60.00, '2025-11-29 11:41:21', '2025-11-29 11:41:21'),
(27, 39, 'ben selem', 'soumaya', 'Chirurgie', '59478100', 'bensalemsoumaya11@gmail.com', 'ghar meleh', '', 90.00, '2025-11-29 11:45:06', '2025-11-29 11:45:06'),
(28, 40, 'dhaouedi', 'houyem', 'Chirurgie', '56987142', 'dhaouedihouyem@gmail.com', 'metline', '', 75.00, '2025-11-29 11:45:43', '2025-11-29 11:45:43'),
(29, 41, 'belaam', 'said', 'Radiologie', '58697412', 'belaamsaid2020@gmail.com', 'sousse', '', 75.00, '2025-11-29 11:46:17', '2025-11-29 11:46:17'),
(30, 42, 'mejri', 'sarah', 'Radiologie', '58963214', 'mejrisarah20@gmail.com', 'beb bhar', '', 70.00, '2025-11-29 11:46:52', '2025-11-29 11:46:52'),
(31, 43, 'abdelmoumen', 'lilia', 'Chirurgie', '56300200', 'abdelmoumenlilia@gmail.com', 'aouina', '', 80.00, '2025-11-29 11:47:35', '2025-11-29 11:47:35'),
(32, 44, 'sfar', 'eya', 'Chirurgie', '20100300', 'sfareya@gmail.com', 'charguia', '', 55.00, '2025-11-29 11:48:06', '2025-11-29 11:48:06');

-- --------------------------------------------------------

--
-- Structure de la table `patients`
--

DROP TABLE IF EXISTS `patients`;
CREATE TABLE IF NOT EXISTS `patients` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `cin` varchar(20) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `date_naissance` date NOT NULL,
  `sexe` enum('M','F') NOT NULL,
  `groupe_sanguin` varchar(5) DEFAULT NULL,
  `adresse` text,
  `telephone` varchar(20) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `personne_contact` varchar(200) DEFAULT NULL,
  `tel_contact` varchar(20) DEFAULT NULL,
  `allergies` text,
  `maladies_chroniques` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cin` (`cin`),
  KEY `idx_nom` (`nom`),
  KEY `idx_cin` (`cin`),
  KEY `idx_telephone` (`telephone`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `patients`
--

INSERT INTO `patients` (`id`, `user_id`, `cin`, `nom`, `prenom`, `date_naissance`, `sexe`, `groupe_sanguin`, `adresse`, `telephone`, `email`, `personne_contact`, `tel_contact`, `allergies`, `maladies_chroniques`, `created_at`, `updated_at`) VALUES
(1, 5, '12345678', 'Jlassi', 'Amira', '1990-05-15', 'F', 'A+', 'Tunis, Rue de la Liberté', '98765432', 'amira@email.com', NULL, NULL, 'Pénicilline', NULL, '2025-11-11 22:23:44', '2025-11-22 07:12:47'),
(2, 6, '23456789', 'Hamdi', 'Yassine', '1985-08-22', 'M', 'O+', 'Ariana, Avenue Habib Bourguiba', '98765433', 'yassine@email.com', NULL, NULL, NULL, 'Diabète type 2', '2025-11-11 22:23:44', '2025-11-22 07:12:47'),
(3, 7, '34567890', 'Saidi', 'Nour', '2000-12-10', 'F', 'B+', 'Ben Arous, Cité Jardins', '98765434', 'nour@email.com', NULL, NULL, 'Arachides', NULL, '2025-11-11 22:23:44', '2025-11-22 07:12:47'),
(4, 12, '45678901', 'Mrad', 'Slim', '1978-03-25', 'M', 'AB+', 'La Marsa, Rue du Lac', '98765435', 'slim@email.com', NULL, NULL, NULL, 'Hypertension', '2025-11-11 22:23:44', '2025-11-23 12:40:48'),
(5, 13, '56789012', 'Rouissi', 'Salma', '1995-07-18', 'F', 'O-', 'Sfax, Avenue de la République', '98765436', 'salma@email.com', NULL, NULL, 'Lactose', NULL, '2025-11-11 22:23:44', '2025-11-23 12:40:48'),
(6, 14, '67890123', 'Karoui', 'Mehdi', '1982-11-30', 'M', 'A-', 'Sousse, Rue de France', '98765437', 'mehdi@email.com', NULL, NULL, NULL, 'Asthme', '2025-11-11 22:23:44', '2025-11-23 12:40:48'),
(7, 15, '78901234', 'Lahmar', 'Wided', '1992-04-05', 'F', 'B-', 'Monastir, Avenue Bourguiba', '98765438', 'wided@email.com', NULL, NULL, 'Pollen', NULL, '2025-11-11 22:23:44', '2025-11-23 12:40:48'),
(9, 16, '01126547', 'bengara', 'roua', '2005-06-01', 'F', 'AB+', 'Bizerte', '256984256', 'bengararoua4@gmail.com', '', '', '', '', '2025-11-23 12:29:55', '2025-11-23 12:40:48'),
(10, 35, '11869475', 'slimi', 'warda', '2000-12-14', 'F', 'AB+', 'tunis', '25478963', 'slimiwarda@gmail.com', '', '', '', '', '2025-11-29 11:40:39', '2025-11-29 11:40:39'),
(11, 37, '11365478', 'benabdallah', 'helmi', '1994-11-30', 'M', 'A+', 'mestir', '58479633', 'benabdallahhelmi88@gmail.com', '', '', '', 'hypertension', '2025-11-29 11:42:32', '2025-11-29 11:42:32'),
(12, 38, '11486532', 'selmi', 'najla', '1988-07-06', 'F', 'A-', 'beb mzej', '20560217', 'selminajla@gmail.com', '', '', '', '', '2025-11-29 11:44:11', '2025-11-29 11:44:11'),
(13, 45, '11759486', 'abdeli', 'amar', '1980-06-18', 'M', 'B-', 'mnihla', '56987411', 'abdeliamar2017@gmail.com', '', '', '', '', '2025-11-29 11:49:12', '2025-11-29 11:49:12'),
(14, 46, '11478596', 'amri', 'haifa', '1999-10-30', 'F', 'AB+', 'tunis', '35962140', 'amrihaifa@gmail.com', 'amri mouhamed', '58796324', '', '', '2025-11-29 11:50:17', '2025-11-29 11:50:17'),
(15, 47, '11478569', 'lasmar', 'chrif', '1987-09-06', 'M', 'O-', 'bizerte', '28456999', 'lasmarchrif@gmail.com', '', '', '', '', '2025-11-29 11:51:19', '2025-11-29 11:51:19');

-- --------------------------------------------------------

--
-- Structure de la table `rendezvous`
--

DROP TABLE IF EXISTS `rendezvous`;
CREATE TABLE IF NOT EXISTS `rendezvous` (
  `id` int NOT NULL AUTO_INCREMENT,
  `patient_id` int NOT NULL,
  `medecin_id` int NOT NULL,
  `date` date NOT NULL,
  `heure` time NOT NULL,
  `motif` text,
  `statut` enum('En attente','Confirmé','Terminé','Annulé') DEFAULT 'En attente',
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  KEY `idx_date` (`date`),
  KEY `idx_statut` (`statut`),
  KEY `idx_medecin_date` (`medecin_id`,`date`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `rendezvous`
--

INSERT INTO `rendezvous` (`id`, `patient_id`, `medecin_id`, `date`, `heure`, `motif`, `statut`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2025-11-11', '09:00:00', 'Consultation de contrôle cardiaque', 'Confirmé', NULL, '2025-11-11 22:23:44', '2025-11-11 22:23:44'),
(2, 2, 2, '2025-11-11', '10:30:00', 'Vaccination enfant', 'Confirmé', NULL, '2025-11-11 22:23:44', '2025-11-11 22:23:44'),
(3, 3, 3, '2025-11-11', '14:00:00', 'Détartrage et contrôle dentaire', 'En attente', NULL, '2025-11-11 22:23:44', '2025-11-11 22:23:44'),
(4, 4, 4, '2025-11-11', '15:30:00', 'Problème de peau - acné', 'Confirmé', NULL, '2025-11-11 22:23:44', '2025-11-11 22:23:44'),
(5, 5, 5, '2025-11-12', '09:30:00', 'Douleur au genou', 'En attente', NULL, '2025-11-11 22:23:44', '2025-11-11 22:23:44'),
(6, 6, 6, '2025-11-12', '11:00:00', 'Consultation prénatale', 'Confirmé', NULL, '2025-11-11 22:23:44', '2025-11-11 22:23:44'),
(7, 7, 7, '2025-11-13', '10:00:00', 'Contrôle de la vue', 'En attente', NULL, '2025-11-11 22:23:44', '2025-11-11 22:23:44'),
(9, 15, 12, '2025-12-08', '00:00:00', '', 'En attente', NULL, '2025-11-29 11:51:57', '2025-11-29 11:51:57'),
(10, 6, 27, '2026-01-07', '00:00:00', '', 'En attente', NULL, '2025-11-29 11:52:26', '2025-11-29 11:52:26'),
(11, 7, 23, '2026-01-30', '00:00:00', '', 'En attente', NULL, '2025-11-29 11:52:48', '2025-11-29 11:52:48'),
(12, 13, 10, '2026-01-02', '00:00:00', '', 'En attente', NULL, '2025-11-29 11:53:55', '2025-11-29 11:53:55'),
(13, 7, 29, '2025-12-02', '00:00:00', '', 'En attente', NULL, '2025-11-29 11:54:13', '2025-11-29 11:54:13'),
(14, 9, 1, '2025-12-01', '00:00:00', '', 'En attente', NULL, '2025-11-29 11:54:46', '2025-11-29 11:54:46'),
(15, 6, 27, '2025-12-01', '00:00:00', '', 'En attente', NULL, '2025-11-29 11:55:11', '2025-11-29 11:55:11'),
(16, 4, 26, '2025-12-30', '00:00:00', '', 'En attente', NULL, '2025-11-29 11:55:24', '2025-11-29 11:55:24'),
(17, 14, 12, '2025-12-12', '00:00:00', '', 'En attente', NULL, '2025-11-29 11:55:41', '2025-11-29 11:55:41'),
(18, 15, 27, '2025-12-02', '00:00:00', '', 'En attente', NULL, '2025-11-29 11:59:12', '2025-11-29 11:59:12'),
(19, 12, 16, '2025-11-29', '00:00:00', '', 'En attente', NULL, '2025-11-29 11:59:39', '2025-11-29 11:59:39');

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(191) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user','medecin') DEFAULT 'user',
  `avatar` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `nom`, `prenom`, `email`, `password`, `role`, `avatar`, `created_at`, `updated_at`) VALUES
(1, 'Admin', 'System', 'admin@clinique.com', '$2y$10$OVcONjl9I6ysIJRPNAYC5.DcY7mcNBhNmp7qLlo9mRu0B/i7.M6Qa', 'admin', 'uploads/avatars/avatar_1_692ad8ed1515b.jpg', '2025-11-22 07:11:55', '2025-11-29 11:28:45'),
(2, 'Ben Ali', 'Mohamed', 'mohamed.benali@clinique.com', '$2y$10$hfl.65FhxWp2.fZT4NpgreyhUpkI8C1ayXlv401efI2cgoXnEmUtu', 'medecin', 'default-avatar.png', '2025-11-22 07:11:55', '2025-11-22 07:14:25'),
(3, 'Trabelsi', 'Fatma', 'fatma.trabelsi@clinique.com', '$2y$10$Ajr29mCzRnqKym6D2ohPJe6Klf/IkwczIB9YH/nV76wKRuVQUrmoW', 'medecin', 'default-avatar.png', '2025-11-22 07:11:55', '2025-11-22 07:14:25'),
(4, 'Bouazizi', 'Ahmed', 'ahmed.bouazizi@clinique.com', '$2y$10$l3JC5i09XcKYAA6vRRgYDeBlUYWPh358ciWXLIUbfyP3HuQjyH48G', 'medecin', 'default-avatar.png', '2025-11-22 07:11:55', '2025-11-22 07:14:25'),
(5, 'Jlassi', 'Amira', 'amira.jlassi@clinique.com', '$2y$10$XeNWAoEhdXg0ATJ1oiRqXOpDPQyIKgtaXqbjfnhwSgs1b2FPUHJ42', 'user', 'default-avatar.png', '2025-11-22 07:11:55', '2025-11-22 07:14:25'),
(6, 'Hamdi', 'Yassine', 'yassine.hamdi@clinique.com', '$2y$10$V7/9HG3aqLp8FUW7tBxMduk72jtF4rKpz0i6nYmp6zs7Bo1rXo4Wi', 'user', 'default-avatar.png', '2025-11-22 07:11:55', '2025-11-22 07:14:25'),
(7, 'Saidi', 'Nour', 'nour.saidi@clinique.com', '$2y$10$puB3DVs5qbywGk4BjBxQWOCSzjMCCS/d3y8n.OlDbb0s6gP6TsflO', 'user', 'default-avatar.png', '2025-11-22 07:11:56', '2025-11-22 07:14:25'),
(8, 'Khalil', 'Leila', 'khalil@clinique.com', '$2y$10$fbH.PAju03XYord4mWzyU.amy6acK6pACFApc9pRXVRbzhdv1ohqi', 'medecin', 'default-avatar.png', '2025-11-23 12:40:47', '2025-11-23 12:40:47'),
(9, 'Mansour', 'Karim', 'mansour@clinique.com', '$2y$10$M5ai.3Ve6/QYCzXSt.KwvOxtxdZ4oparqlaXqibCSxG71Q9tfLLTW', 'medecin', 'default-avatar.png', '2025-11-23 12:40:47', '2025-11-23 12:40:47'),
(10, 'Gharbi', 'Samia', 'gharbi@clinique.com', '$2y$10$dMKui6hvdXllRCa.yJ5gnuMUVIYVer6A/iNMF.33fyZVW.QXrEY3u', 'medecin', 'default-avatar.png', '2025-11-23 12:40:47', '2025-11-23 12:40:47'),
(11, 'Sassi', 'Nabil', 'sassi@clinique.com', '$2y$10$XOaEJdhByVDtUKI4ZJ6iH.ldw8qEelYcXjTbTEG9cX2MaWDTjbU3.', 'medecin', 'default-avatar.png', '2025-11-23 12:40:47', '2025-11-23 12:40:47'),
(12, 'Mrad', 'Slim', 'slim@email.com', '$2y$10$49iP4b2qlGoxGM7wlEuVWOF.XfsnwK6/8bxHspHvipBfCKCkgWcHG', 'user', 'default-avatar.png', '2025-11-23 12:40:48', '2025-11-23 12:40:48'),
(13, 'Rouissi', 'Salma', 'salma@email.com', '$2y$10$9t3YvGTxtjHqdCl7Qhf/wOgHDY3EwrvlZOPwzW/X7zD3hdexRnYV2', 'user', 'default-avatar.png', '2025-11-23 12:40:48', '2025-11-23 12:40:48'),
(14, 'Karoui', 'Mehdi', 'mehdi@email.com', '$2y$10$2kBbsIkzpc2axYRk/4IudOALd7gdnHyRho5lhSh/TWeUxRFIvZRbK', 'user', 'default-avatar.png', '2025-11-23 12:40:48', '2025-11-23 12:40:48'),
(15, 'Lahmar', 'Wided', 'wided@email.com', '$2y$10$ExiXJAhvsThpl7Bp0ny7iO9P5Y00juCQ5Uyz9errwkGbhVHHRu2KG', 'user', 'default-avatar.png', '2025-11-23 12:40:48', '2025-11-23 12:40:48'),
(16, 'bengara', 'roua', 'bengararoua4@gmail.com', '$2y$10$7g/oOIF2KvD.5vjXezDW.OmY37eG6UtMGWrFARbS1R3PcN3nsvDXO', 'user', 'default-avatar.png', '2025-11-23 12:40:48', '2025-11-23 12:40:48'),
(17, 'karwi', 'ahmed', 'karwiahmed@gmail.com', '$2y$10$6BnnVhTxg4CIz/8Lrd6Bb.ONMPmD5Jt3OJgSlhOXPD3ox3UUyjrLO', 'medecin', 'default-avatar.png', '2025-11-23 12:43:43', '2025-11-23 12:43:43'),
(18, 'ayari', 'mustapha', 'ayarimustapha78@gmail.com', '$2y$10$lTOlQzGK4boqfC4PKhRGye.SpmUSlGe.D9bZb4kky3O1jkUvZNeh.', 'medecin', 'default-avatar.png', '2025-11-29 10:49:42', '2025-11-29 10:49:42'),
(19, 'Ben Amor', 'achraf', 'benamorachra@gmail.com', '$2y$10$gaC0i2Y2gvQDLuCqnxzeZuiVN0lLemYBgD64S8.63V4R/QOArJ3QS', 'medecin', 'default-avatar.png', '2025-11-29 10:50:51', '2025-11-29 10:50:51'),
(20, 'charki', 'chawki', 'charkichawki32@gmail.com', '$2y$10$MxWQ0uhQd1dY2IV6ufQlcOi.972EuD8TVB6rl4ZPNTYAoD8avBdOi', 'medecin', 'default-avatar.png', '2025-11-29 10:52:02', '2025-11-29 10:52:02'),
(21, 'ben salem', 'arwa', 'bensalemarwa78@gmail.com', '$2y$10$ESvRSwWTLOUVjVapsp32ZOVySE7AQ3/TjJam4lNvnPV4SYFk59jBO', 'medecin', 'default-avatar.png', '2025-11-29 10:53:33', '2025-11-29 10:53:33'),
(22, 'bahrini', 'alma', 'bahrinialma11@gmail.com', '$2y$10$VAvJB/O743UJZzjiErLwCOl1Fxmheh1lQnTFv0yrsAD8yivtO/gh2', 'medecin', 'default-avatar.png', '2025-11-29 10:55:53', '2025-11-29 10:55:53'),
(23, 'lamin', 'slimen', 'laminslimen48@gmail.com', '$2y$10$5E26E1V0HUt6xnDSx1fxjuXNbl5Y58JNgrzEyNyTr.Ot.DZigAR9y', 'medecin', 'default-avatar.png', '2025-11-29 10:57:20', '2025-11-29 10:57:20'),
(24, 'bousalem', 'tahe', 'bousalemtahe25@gmail.com', '$2y$10$RFIGpd4Vwg238lRXjU66eOVOF5/hGjGRGQAzyq6rsIed9aFl7fQOW', 'medecin', 'default-avatar.png', '2025-11-29 10:58:43', '2025-11-29 10:58:43'),
(25, 'cherif', 'emna', 'cherifcherif@gmailcom', '$2y$10$4h5SAs9qLqUrfkyv4lpGHu5etOPmQOJnpQ3n/YA0r89YW3JO9P1DS', 'medecin', 'default-avatar.png', '2025-11-29 10:59:28', '2025-11-29 10:59:28'),
(26, 'ben abes', 'malek', 'benabesmalek3@gmail.com', '$2y$10$.ZnB.vhcLem4QQ3uePcyQ.RGYLIL26HG.KkE0H0HqhuvL5XZdMqvK', 'medecin', 'default-avatar.png', '2025-11-29 11:00:50', '2025-11-29 11:00:50'),
(27, 'marweni', 'chaima', 'marwenichaima22@gmail.com', '$2y$10$.tFPHNE3kghLwg.3mFRzJu77T9XoRhii4cgg3er5T/lfXYOgCiutW', 'medecin', 'default-avatar.png', '2025-11-29 11:01:59', '2025-11-29 11:01:59'),
(28, 'arbi', 'oussama', 'arbioussama@gmail.com', '$2y$10$QB1FNakoBVSlVTYsPGzEpu2Trvd35bboJvaB3qPlMv3goeEf7czEy', 'medecin', 'default-avatar.png', '2025-11-29 11:30:02', '2025-11-29 11:30:02'),
(29, 'dridi', 'mariem', 'dridimariem6@gmail.com', '$2y$10$S.3TCp/6tRcyIaPVKMdjDOzUi6illg84X7t7BjFqFCr5ks11bXKRu', 'medecin', 'default-avatar.png', '2025-11-29 11:31:26', '2025-11-29 11:31:26'),
(30, 'wardi', 'youssef', 'wardiyoussef@gmail.com', '$2y$10$lHFml/38604WvSWPHpSzYexUxHd5R5K7Fz7FMvBMLI5dWSQDcam7C', 'medecin', 'default-avatar.png', '2025-11-29 11:32:39', '2025-11-29 11:32:39'),
(31, 'ghazweni', 'ela', 'ghazweniela11@gmail.com', '$2y$10$gBBrcqee2UhCJ85NGJmJx.sUSHz/dx7/q5hH.lTtbPFVhA6/J.yEK', 'medecin', 'default-avatar.png', '2025-11-29 11:33:53', '2025-11-29 11:33:53'),
(32, 'dhahbi', 'lina', 'dhahbilina@gmail.com', '$2y$10$faxFfxEzBycO0WS8QX4DFul4KI9J3fNznX783wo/Y.f50G7zRkNCa', 'medecin', 'default-avatar.png', '2025-11-29 11:37:36', '2025-11-29 11:37:36'),
(33, 'khassiba', 'slim', 'khassibaslim@gmail.com', '$2y$10$EjX7cZW6qN4o7VbxT6dlnOMeYRy9xh0Q9OdsAFxW6fw2/xgIpyAaO', 'medecin', 'default-avatar.png', '2025-11-29 11:38:16', '2025-11-29 11:38:16'),
(34, 'lahouel', 'samira', 'lahouelsamira47@gmail.com', '$2y$10$jj0h9/Ykz4wPumkqhXsYPew34fbjyJC/0GbCLP.doQ0nLmjBI.Gbm', 'medecin', 'default-avatar.png', '2025-11-29 11:39:28', '2025-11-29 11:39:28'),
(35, 'slimi', 'warda', 'slimiwarda@gmail.com', '$2y$10$wE3.xsv8Q.h8sLnN8suegexo/Q/.dmOo7aRETL8HPArhyeqgpIJnW', 'user', 'default-avatar.png', '2025-11-29 11:40:39', '2025-11-29 11:40:39'),
(36, 'cherif', 'rjab', 'cherifrjab@gmail.com', '$2y$10$EEyW0OP0tbh4HkIduNai3OGfueaS0YS.iDbnupQaT6hDjp1F40W2O', 'medecin', 'default-avatar.png', '2025-11-29 11:41:21', '2025-11-29 11:41:21'),
(37, 'benabdallah', 'helmi', 'benabdallahhelmi88@gmail.com', '$2y$10$vd6chY/pmGYkwdeDYWpITuJy/jIZXhlkiZWcUsFiG1sRrmYEIlzqC', 'user', 'default-avatar.png', '2025-11-29 11:42:32', '2025-11-29 11:42:32'),
(38, 'selmi', 'najla', 'selminajla@gmail.com', '$2y$10$p4eZaf3LjroESaUiB91KWeeU.cV8tFO2zRE01AIz7Gg9u5bzPCQV.', 'user', 'default-avatar.png', '2025-11-29 11:44:11', '2025-11-29 11:44:11'),
(39, 'ben selem', 'soumaya', 'bensalemsoumaya11@gmail.com', '$2y$10$sojybNi0Xuh.9yAVtyG9lOthYxHxj0/xuH2WvuuM7NRt7Au87WvTi', 'medecin', 'default-avatar.png', '2025-11-29 11:45:06', '2025-11-29 11:45:06'),
(40, 'dhaouedi', 'houyem', 'dhaouedihouyem@gmail.com', '$2y$10$LwzHOygGW0xADRrj2h/zwO.xTHSR5CP7Wj.hiDqyi/4qd4qNRdYN.', 'medecin', 'default-avatar.png', '2025-11-29 11:45:43', '2025-11-29 11:45:43'),
(41, 'belaam', 'said', 'belaamsaid2020@gmail.com', '$2y$10$TLi9BtHyPCfrh05Er/xrnOmC4GpjNzsapmFTfCqoZQPz.UWMr7AJy', 'medecin', 'default-avatar.png', '2025-11-29 11:46:17', '2025-11-29 11:46:17'),
(42, 'mejri', 'sarah', 'mejrisarah20@gmail.com', '$2y$10$c1pBiYFrfW9o0nu/nBMrn.5kK3.frdrj54ijG/DqNOm0c/grT0ik6', 'medecin', 'default-avatar.png', '2025-11-29 11:46:52', '2025-11-29 11:46:52'),
(43, 'abdelmoumen', 'lilia', 'abdelmoumenlilia@gmail.com', '$2y$10$IuhSBh3bPD2WiLjShMblp.XCUQbljj58tAY3kBX66bCxAV9YiJF6O', 'medecin', 'default-avatar.png', '2025-11-29 11:47:35', '2025-11-29 11:47:35'),
(44, 'sfar', 'eya', 'sfareya@gmail.com', '$2y$10$6LOcHoBA2JMMVD/hgXIaduyi.nIWT7eFAoswpxvae18aFWqhQ1NX.', 'medecin', 'default-avatar.png', '2025-11-29 11:48:06', '2025-11-29 11:48:06'),
(45, 'abdeli', 'amar', 'abdeliamar2017@gmail.com', '$2y$10$0CU78ucdYBfF.03d1RAYFOKhTtKGUaFPC20uGze3eAXLnNnC3mB9a', 'user', 'default-avatar.png', '2025-11-29 11:49:12', '2025-11-29 11:49:12'),
(46, 'amri', 'haifa', 'amrihaifa@gmail.com', '$2y$10$Vj0pra1TB9tY9upK4vqSNepoYsgu5qKsbmVABiRGCgdzSctEDyQpW', 'user', 'default-avatar.png', '2025-11-29 11:50:17', '2025-11-29 11:50:17'),
(47, 'lasmar', 'chrif', 'lasmarchrif@gmail.com', '$2y$10$P64KsBjagyNUmCJtXZz5uu.Tq7DYHZu7qwfyBq3VS0smF1/Ze0552', 'user', 'default-avatar.png', '2025-11-29 11:51:19', '2025-11-29 11:51:19');

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `consultations`
--
ALTER TABLE `consultations`
  ADD CONSTRAINT `consultations_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `consultations_ibfk_2` FOREIGN KEY (`medecin_id`) REFERENCES `medecins` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `consultations_ibfk_3` FOREIGN KEY (`rendezvous_id`) REFERENCES `rendezvous` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `rendezvous`
--
ALTER TABLE `rendezvous`
  ADD CONSTRAINT `rendezvous_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rendezvous_ibfk_2` FOREIGN KEY (`medecin_id`) REFERENCES `medecins` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
