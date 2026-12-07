-- A exécuter UNE SEULE FOIS si la table `reviews` existe déjà (créée avant l'ajout des photos).
-- (Si vous recréez la base avec sql/reviews.sql, ce fichier est inutile.)
ALTER TABLE reviews ADD COLUMN photo VARCHAR(255) NULL AFTER commentaire;
