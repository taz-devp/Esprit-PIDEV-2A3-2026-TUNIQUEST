-- À exécuter une seule fois dans phpMyAdmin, base Marketplace
ALTER TABLE annonce
  ADD COLUMN nom_partageur VARCHAR(120) NOT NULL DEFAULT '' AFTER id_categorie,
  ADD COLUMN spoken_languages TEXT NOT NULL AFTER nom_partageur,
  ADD COLUMN telephone_professionnel VARCHAR(25) NOT NULL DEFAULT '' AFTER spoken_languages,
  ADD COLUMN email_professionnel VARCHAR(190) NOT NULL DEFAULT '' AFTER telephone_professionnel;
