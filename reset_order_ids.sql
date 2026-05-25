-- Run this in phpMyAdmin to reset order IDs back to 1
-- WARNING: Only safe to run if you have no real patient orders you want to keep
-- If you have test orders, this clears them all

USE `pharmaconnect_db`;

-- Delete all test orders and related data
DELETE FROM messages;
DELETE FROM order_items;
DELETE FROM orders;
DELETE FROM prescriptions;

-- Reset auto-increment to 1
ALTER TABLE orders AUTO_INCREMENT = 1;
ALTER TABLE prescriptions AUTO_INCREMENT = 1;
ALTER TABLE messages AUTO_INCREMENT = 1;

SELECT 'Done! Next order will be #1' AS result;
