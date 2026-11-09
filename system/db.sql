-- db.sql
-- Tabellendefinitionen für Brandkit (users aus dem IM4-Boilerplate, dazu Markenprofil)

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY (`email`)
);

-- Markenprofil: genau ein Profil pro User (UNIQUE auf user_id).
-- Ob das Profil vollständig ist, wird in PHP aus den Einträgen berechnet, nicht gespeichert.
CREATE TABLE IF NOT EXISTS `brand_profiles` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `onboarding_status` ENUM('schnellstart', 'vertiefung', 'abgeschlossen') NOT NULL DEFAULT 'schnellstart',
  `logo_path` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_brand_profiles_user` (`user_id`),
  CONSTRAINT `fk_brand_profiles_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Entscheide zu KI-Vorschlägen. Gespeichert wird erst, wenn die Person annimmt oder ablehnt.
-- Post, Bild und Caption werden hier bewusst nicht gespeichert (keine Brand-Check-Historie).
CREATE TABLE IF NOT EXISTS `profile_suggestions` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `profile_id` INT NOT NULL,
  `field_key` VARCHAR(50) NOT NULL,
  `suggested_value` TEXT NOT NULL,
  `reason` TEXT NULL,
  `status` ENUM('angenommen', 'abgelehnt') NOT NULL,
  `decided_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_profile_suggestions_profile` (`profile_id`),
  CONSTRAINT `fk_profile_suggestions_profile` FOREIGN KEY (`profile_id`)
    REFERENCES `brand_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Eine Zeile pro Angabe im Markenprofil. Listenfelder (z.B. wert, farbe) haben mehrere Zeilen.
-- source: 'nutzer' = selbst festgelegt, 'ki' = von der KI vorgeschlagen und bestätigt.
-- Erlaubte field_key-Werte werden in PHP geprüft.
CREATE TABLE IF NOT EXISTS `brand_profile_entries` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `profile_id` INT NOT NULL,
  `field_key` VARCHAR(50) NOT NULL,
  `value` TEXT NOT NULL,
  `position` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `source` ENUM('nutzer', 'ki') NOT NULL DEFAULT 'nutzer',
  `suggestion_id` INT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_entries_profile_field` (`profile_id`, `field_key`),
  CONSTRAINT `fk_entries_profile` FOREIGN KEY (`profile_id`)
    REFERENCES `brand_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_entries_suggestion` FOREIGN KEY (`suggestion_id`)
    REFERENCES `profile_suggestions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
