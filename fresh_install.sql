-- PharmaConnect Rwanda — Fresh Install Reset
-- Run this in phpMyAdmin ONLY on a fresh install to reset order numbering to 1
-- WARNING: This deletes ALL orders, messages and order items!

USE `pharmaconnect_db`;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `messages`;
TRUNCATE TABLE `order_items`;
TRUNCATE TABLE `orders`;
TRUNCATE TABLE `notifications`;
TRUNCATE TABLE `prescriptions`;
SET FOREIGN_KEY_CHECKS = 1;

ALTER TABLE `orders` AUTO_INCREMENT = 1;

SELECT 'Reset complete. Next order will be #1' AS result;
