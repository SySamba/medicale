-- Table pour stocker les pièces jointes des tâches
CREATE TABLE IF NOT EXISTS `taches_pieces_jointes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `tache_id` INT NOT NULL,
    `nom_fichier` VARCHAR(255) NOT NULL,
    `nom_original` VARCHAR(255) NOT NULL,
    `taille` INT NOT NULL,
    `type_mime` VARCHAR(100),
    `uploaded_by` INT NOT NULL,
    `date_upload` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`tache_id`) REFERENCES `taches`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Index pour améliorer les performances
CREATE INDEX idx_tache_id ON taches_pieces_jointes(tache_id);
