-- Ajouter les colonnes pour les comptes rendus de réunions
ALTER TABLE `reunions` 
ADD COLUMN `compte_rendu` TEXT NULL AFTER `ordre_du_jour`,
ADD COLUMN `decisions` TEXT NULL AFTER `compte_rendu`,
ADD COLUMN `actions_suivre` TEXT NULL AFTER `decisions`,
ADD COLUMN `compte_rendu_par` INT NULL AFTER `actions_suivre`,
ADD COLUMN `compte_rendu_date` DATETIME NULL AFTER `compte_rendu_par`,
ADD COLUMN `date_modification` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `compte_rendu_date`;

-- Ajouter la colonne date_modification aux tâches si elle n'existe pas
ALTER TABLE `taches` 
ADD COLUMN `date_modification` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Ajouter la colonne date_modification aux utilisateurs si elle n'existe pas
ALTER TABLE `users` 
ADD COLUMN `date_modification` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
