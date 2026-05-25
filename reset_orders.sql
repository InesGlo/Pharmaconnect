-- PharmaConnect Rwanda — Reset Order IDs to start from 1
-- Run this in phpMyAdmin SQL tab ONLY when you want to clear all test orders
-- WARNING: This deletes all existing orders, order items and messages

USE `pharmaconnect_db`;

-- Delete all test data
SET FOREIGN_KEY_CHECKS = 0;
DELETE FROM order_items;
DELETE FROM orders;
DELETE FROM messages;
DELETE FROM notifications;
DELETE FROM prescriptions;
SET FOREIGN_KEY_CHECKS = 1;

-- Reset AUTO_INCREMENT so next order starts at #1
ALTER TABLE orders AUTO_INCREMENT = 1;
ALTER TABLE order_items AUTO_INCREMENT = 1;
ALTER TABLE messages AUTO_INCREMENT = 1;
ALTER TABLE notifications AUTO_INCREMENT = 1;
ALTER TABLE prescriptions AUTO_INCREMENT = 1;

SELECT 'Done! Next order will be #1' AS result;
