-- A executer UNE fois sur une base existante.
-- 1) Attribut expire_at du diagramme de classes (une demande "En attente" expire au debut du creneau)
ALTER TABLE `reservations` ADD COLUMN `expire_at` DATETIME NULL AFTER `end_date`;
UPDATE `reservations` SET `expire_at` = `start_date` WHERE `status` = 'En attente';
UPDATE `reservations` SET `expire_at` = `end_date`   WHERE `expire_at` IS NULL;
ALTER TABLE `reservations` MODIFY `expire_at` DATETIME NOT NULL;

-- 2) (optionnel) promouvoir un compte existant en administrateur :
-- UPDATE `users` SET `role` = 'admin' WHERE `email` = 'votre@email.com';

-- 3) Motif de refus affiche a l'utilisateur
ALTER TABLE `reservations` ADD COLUMN `admin_message` VARCHAR(255) NULL;

-- 4) Paiement (blocage 5 minutes)
ALTER TABLE `resources` ADD COLUMN `price` DECIMAL(10,2) NOT NULL DEFAULT 50.00 AFTER `total_qty`;
ALTER TABLE `reservations` ADD COLUMN `amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
    ADD COLUMN `paid_at` DATETIME NULL, ADD COLUMN `payment_ref` VARCHAR(40) NULL;
