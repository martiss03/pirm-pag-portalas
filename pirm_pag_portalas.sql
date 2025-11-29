-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2025 at 06:29 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pirm_pag_portalas`
--

-- --------------------------------------------------------

--
-- Table structure for table `apklausos_irasas`
--

CREATE TABLE `apklausos_irasas` (
  `id` int(10) UNSIGNED NOT NULL,
  `naudotojas_id` int(10) UNSIGNED NOT NULL,
  `temperatura` decimal(4,2) DEFAULT NULL,
  `pakiles_spaudimas` tinyint(1) DEFAULT NULL,
  `prakaitavimas` tinyint(1) DEFAULT NULL,
  `skauda_akis` tinyint(1) DEFAULT NULL,
  `skauda_pilva` tinyint(1) DEFAULT NULL,
  `svaigsta_galva` tinyint(1) DEFAULT NULL,
  `skauda_gerkle` tinyint(1) DEFAULT NULL,
  `rekomenduojama_specialybe_id` int(10) UNSIGNED DEFAULT NULL,
  `sukurta` timestamp NOT NULL DEFAULT current_timestamp(),
  `simptomu_santrauka` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `apklausos_irasas`
--

INSERT INTO `apklausos_irasas` (`id`, `naudotojas_id`, `temperatura`, `pakiles_spaudimas`, `prakaitavimas`, `skauda_akis`, `skauda_pilva`, `svaigsta_galva`, `skauda_gerkle`, `rekomenduojama_specialybe_id`, `sukurta`, `simptomu_santrauka`) VALUES
(9, 1, 38.60, 1, 1, 1, 1, 1, 1, NULL, '2025-11-25 17:27:30', 'Akių / regėjimo nusiskundimai, Staigi akių simptomų pradžia (≤24 val.), Labai paraudusios akys ar pūlingos išskyros, Pablogėjęs matymas pastarosiomis dienomis'),
(10, 1, NULL, 1, 1, 1, 1, 1, 1, NULL, '2025-11-25 17:39:46', 'Odos bėrimas ar kiti odos pakitimai, Apgamas ar dėmė greitai keičiasi ar kraujuoja'),
(11, 1, NULL, 1, 1, 1, 1, 1, 1, NULL, '2025-11-25 17:46:22', 'Ausų, nosies ar gerklės nusiskundimai, Stiprus gerklės skausmas ar sunku nuryti, Ausų skausmas, ūžesys ar pablogėjusi klausa, Ausų ar gerklės simptomai tęsiasi >7 dienas'),
(12, 1, 38.60, 1, 1, 1, 1, 1, 1, NULL, '2025-11-25 18:43:15', 'Ausų, nosies ar gerklės nusiskundimai, Ausų ar gerklės simptomai tęsiasi >7 dienas'),
(13, 1, 40.00, 1, 1, 1, 1, 1, 1, 2, '2025-11-25 19:05:29', 'Stiprūs bendri simptomai / vidaus organų nusiskundimai, Alpimo ar ryškaus svaigimo epizodai'),
(14, 1, 37.60, 1, 1, 1, 1, 1, 1, 4, '2025-11-25 19:27:00', 'Akių / regėjimo nusiskundimai, Staigi akių simptomų pradžia (≤24 val.), Labai paraudusios akys ar pūlingos išskyros'),
(15, 1, NULL, 1, 1, 1, 1, 1, 1, 4, '2025-11-25 19:35:21', 'Akių / regėjimo nusiskundimai, Pablogėjęs matymas pastarosiomis dienomis'),
(16, 1, 41.00, 1, 1, 1, 1, 1, 1, 4, '2025-11-25 21:05:00', 'Akių / regėjimo nusiskundimai, Pablogėjęs matymas pastarosiomis dienomis');

-- --------------------------------------------------------

--
-- Table structure for table `naudotojas`
--

CREATE TABLE `naudotojas` (
  `id` int(10) UNSIGNED NOT NULL,
  `vardas` varchar(80) NOT NULL,
  `pavarde` varchar(120) NOT NULL,
  `el_pastas` varchar(255) DEFAULT NULL,
  `el_pastas_norm` varchar(255) GENERATED ALWAYS AS (lcase(`el_pastas`)) STORED,
  `telefono_numeris` varchar(32) DEFAULT NULL,
  `gimimo_data` date DEFAULT NULL,
  `slaptazodzio_hash` varchar(255) DEFAULT NULL,
  `specialybe_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `naudotojas`
--

INSERT INTO `naudotojas` (`id`, `vardas`, `pavarde`, `el_pastas`, `telefono_numeris`, `gimimo_data`, `slaptazodzio_hash`, `specialybe_id`) VALUES
(1, 'Martynas', 'Jasiukaitis', 'martynas@gmail.com', '+37061891893', '2003-07-26', '$2y$10$SKq0g3rUEbVx3ijRqznluO1oLfWfWURc0xoJJqG6oDp.9Tnwr60R.', NULL),
(2, 'Simas', 'Velioniškis', 'simas@gmail.com', '+37068564756', '2004-11-02', '$2y$10$8bQyMEOwqUEYD0PD0ej5UuETL.Or7h.ZNoMQT8T3E6kT.FbwEwqpS', 4),
(10, 'Vardenis', 'Pavardenis', 'vardenis@pastas.com', '+370848192', '2004-12-01', '$2y$10$yaEWdKsf5x8.OFjyPyBcquvEU9hmSumQPlto2dch1Im9zmBu5gFuK', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `registracija`
--

CREATE TABLE `registracija` (
  `id` int(10) UNSIGNED NOT NULL,
  `naudotojas_id` int(10) UNSIGNED NOT NULL,
  `specialistas_id` int(10) UNSIGNED NOT NULL,
  `pradzia` datetime NOT NULL,
  `pabaiga` datetime NOT NULL,
  `busena` enum('LAUKIAMA','PATVIRTINTA','ATSAUKTA') NOT NULL DEFAULT 'LAUKIAMA',
  `komentaras` text DEFAULT NULL,
  `apklausa_id` int(11) DEFAULT NULL,
  `rodyti_artimiausiuose` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `registracija`
--

INSERT INTO `registracija` (`id`, `naudotojas_id`, `specialistas_id`, `pradzia`, `pabaiga`, `busena`, `komentaras`, `apklausa_id`, `rodyti_artimiausiuose`) VALUES
(6, 1, 2, '2025-11-19 12:30:00', '2025-11-19 13:00:00', 'ATSAUKTA', NULL, NULL, 1),
(7, 1, 2, '2025-11-18 10:30:00', '2025-11-18 11:00:00', 'ATSAUKTA', 'asgknabsg', NULL, 1),
(8, 1, 2, '2025-11-11 11:00:00', '2025-11-11 11:30:00', 'PATVIRTINTA', NULL, NULL, 1),
(9, 1, 2, '2025-11-11 12:00:00', '2025-11-11 12:30:00', 'ATSAUKTA', NULL, NULL, 1),
(10, 1, 2, '2025-11-07 08:00:00', '2025-11-07 08:30:00', '', NULL, NULL, 1),
(12, 1, 2, '2025-11-27 12:00:00', '2025-11-27 12:30:00', 'ATSAUKTA', NULL, 16, 1),
(13, 1, 2, '2025-12-01 12:00:00', '2025-12-01 12:30:00', 'PATVIRTINTA', 'Jaučiuosi labai blogai, pablogėjo regėjimas', 16, 0),
(15, 1, 2, '2025-11-27 10:00:00', '2025-11-27 10:30:00', '', NULL, 16, 1);

--
-- Triggers `registracija`
--
DELIMITER $$
CREATE TRIGGER `trg_reg_check_specialistas_ins` BEFORE INSERT ON `registracija` FOR EACH ROW BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM `naudotojas` u
    WHERE u.`id` = NEW.`specialistas_id`
      AND u.`specialybe_id` IS NOT NULL
  ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'specialistas_id turi rodyti į naudotoją su specialybe_id';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_reg_check_specialistas_upd` BEFORE UPDATE ON `registracija` FOR EACH ROW BEGIN
  IF NEW.`specialistas_id` <> OLD.`specialistas_id`
     OR NEW.`specialistas_id` IS NULL THEN
    IF NOT EXISTS (
      SELECT 1 FROM `naudotojas` u
      WHERE u.`id` = NEW.`specialistas_id`
        AND u.`specialybe_id` IS NOT NULL
    ) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'specialistas_id turi rodyti į naudotoją su specialybe_id';
    END IF;
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_reg_laikas_ins` BEFORE INSERT ON `registracija` FOR EACH ROW BEGIN
  IF NOT (NEW.`pradzia` < NEW.`pabaiga`) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'pradzia turi būti mažiau nei pabaiga';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_reg_laikas_upd` BEFORE UPDATE ON `registracija` FOR EACH ROW BEGIN
  IF NOT (NEW.`pradzia` < NEW.`pabaiga`) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'pradzia turi būti mažiau nei pabaiga';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_reg_no_overlap_ins` BEFORE INSERT ON `registracija` FOR EACH ROW BEGIN
  IF EXISTS (
    SELECT 1 FROM `registracija` r
    WHERE r.`specialistas_id` = NEW.`specialistas_id`
      AND NOT (NEW.`pabaiga` <= r.`pradzia` OR NEW.`pradzia` >= r.`pabaiga`)
  ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Registracijos persidengia tam pačiam specialistui';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_reg_no_overlap_upd` BEFORE UPDATE ON `registracija` FOR EACH ROW BEGIN
  IF EXISTS (
    SELECT 1 FROM `registracija` r
    WHERE r.`specialistas_id` = NEW.`specialistas_id`
      AND r.`id` <> OLD.`id`
      AND NOT (NEW.`pabaiga` <= r.`pradzia` OR NEW.`pradzia` >= r.`pabaiga`)
  ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Registracijos persidengia tam pačiam specialistui';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `specialybe`
--

CREATE TABLE `specialybe` (
  `id` int(10) UNSIGNED NOT NULL,
  `pavadinimas` varchar(120) NOT NULL,
  `konsultacijos_trukme_min` tinyint(3) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `specialybe`
--

INSERT INTO `specialybe` (`id`, `pavadinimas`, `konsultacijos_trukme_min`) VALUES
(1, 'Šeimos medicina', 15),
(2, 'Vidaus ligos', 15),
(3, 'Dermatologija', 30),
(4, 'Akių ligos (oftalmologija)', 30),
(5, 'Ausų, nosies ir gerklės ligos (LOR)', 15);

--
-- Triggers `specialybe`
--
DELIMITER $$
CREATE TRIGGER `trg_specialybe_trukme_ins` BEFORE INSERT ON `specialybe` FOR EACH ROW BEGIN
  IF NEW.`konsultacijos_trukme_min` NOT IN (15,30) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'konsultacijos_trukme_min turi būti 15 arba 30';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_specialybe_trukme_upd` BEFORE UPDATE ON `specialybe` FOR EACH ROW BEGIN
  IF NEW.`konsultacijos_trukme_min` NOT IN (15,30) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'konsultacijos_trukme_min turi būti 15 arba 30';
  END IF;
END
$$
DELIMITER ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `apklausos_irasas`
--
ALTER TABLE `apklausos_irasas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_apklausa_user` (`naudotojas_id`),
  ADD KEY `ix_apklausa_rek_spec` (`rekomenduojama_specialybe_id`);

--
-- Indexes for table `naudotojas`
--
ALTER TABLE `naudotojas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_naudotojas_email_norm` (`el_pastas_norm`),
  ADD KEY `ix_naudotojas_specialybe` (`specialybe_id`),
  ADD KEY `idx_naudotojas_specialybe_id` (`specialybe_id`);

--
-- Indexes for table `registracija`
--
ALTER TABLE `registracija`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_reg_user` (`naudotojas_id`),
  ADD KEY `ix_reg_spec_time` (`specialistas_id`,`pradzia`,`pabaiga`);

--
-- Indexes for table `specialybe`
--
ALTER TABLE `specialybe`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_specialybe_pavadinimas` (`pavadinimas`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `apklausos_irasas`
--
ALTER TABLE `apklausos_irasas`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `naudotojas`
--
ALTER TABLE `naudotojas`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `registracija`
--
ALTER TABLE `registracija`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `specialybe`
--
ALTER TABLE `specialybe`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `apklausos_irasas`
--
ALTER TABLE `apklausos_irasas`
  ADD CONSTRAINT `fk_apklausa_rek_spec` FOREIGN KEY (`rekomenduojama_specialybe_id`) REFERENCES `specialybe` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_apklausa_user` FOREIGN KEY (`naudotojas_id`) REFERENCES `naudotojas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `naudotojas`
--
ALTER TABLE `naudotojas`
  ADD CONSTRAINT `fk_naudotojas_specialybe` FOREIGN KEY (`specialybe_id`) REFERENCES `specialybe` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `registracija`
--
ALTER TABLE `registracija`
  ADD CONSTRAINT `fk_reg_spec` FOREIGN KEY (`specialistas_id`) REFERENCES `naudotojas` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reg_user` FOREIGN KEY (`naudotojas_id`) REFERENCES `naudotojas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
