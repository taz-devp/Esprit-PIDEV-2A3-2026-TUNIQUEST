
ALTER TABLE `reservations` ADD COLUMN `expire_at` DATETIME NULL AFTER `end_date`;
UPDATE `reservations` SET `expire_at` = `start_date` WHERE `status` = 'En attente';
UPDATE `reservations` SET `expire_at` = `end_date`   WHERE `expire_at` IS NULL;
ALTER TABLE `reservations` MODIFY `expire_at` DATETIME NOT NULL;




ALTER TABLE `reservations` ADD COLUMN `admin_message` VARCHAR(255) NULL;

ALTER TABLE `resources` ADD COLUMN `price` DECIMAL(10,2) NOT NULL DEFAULT 50.00 AFTER `total_qty`;
ALTER TABLE `reservations` ADD COLUMN `amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
    ADD COLUMN `paid_at` DATETIME NULL, ADD COLUMN `payment_ref` VARCHAR(40) NULL;
