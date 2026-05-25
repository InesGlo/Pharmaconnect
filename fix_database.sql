-- PharmaConnect Rwanda — Database Fix Script
-- Run this in phpMyAdmin SQL tab if inventory or pharmacist assignments are broken

USE `pharmaconnect_db`;

-- Fix pharmacist assignments based on email
UPDATE pharmacies ph
JOIN users u ON u.email = 'marie@pharmaconnect.rw'
SET ph.pharmacist_id = u.id
WHERE ph.name = 'Musanze Central Pharmacy';

UPDATE pharmacies ph
JOIN users u ON u.email = 'jean@pharmaconnect.rw'
SET ph.pharmacist_id = u.id
WHERE ph.name = 'Rubavu Road Pharmacy';

UPDATE pharmacies ph
JOIN users u ON u.email = 'alice@pharmaconnect.rw'
SET ph.pharmacist_id = u.id
WHERE ph.name = 'Kinigi Pharmacy';

UPDATE pharmacies ph
JOIN users u ON u.email = 'david@pharmaconnect.rw'
SET ph.pharmacist_id = u.id
WHERE ph.name = 'Cyuve Health Pharmacy';

UPDATE pharmacies ph
JOIN users u ON u.email = 'grace@pharmaconnect.rw'
SET ph.pharmacist_id = u.id
WHERE ph.name = 'Kigali City Pharmacy';

UPDATE pharmacies ph
JOIN users u ON u.email = 'patrick@pharmaconnect.rw'
SET ph.pharmacist_id = u.id
WHERE ph.name = 'Kimironko Health Pharmacy';

-- Add inventory for all pharmacies based on medicine names (safe to re-run)
INSERT IGNORE INTO inventory (medicine_id, pharmacy_id, quantity, price, expiry_date)
SELECT m.id, p.id, 
  FLOOR(50 + RAND() * 300),
  CASE m.category_id 
    WHEN 1 THEN FLOOR(400 + RAND() * 600)
    WHEN 2 THEN FLOOR(2000 + RAND() * 5000)
    WHEN 3 THEN FLOOR(800 + RAND() * 2000)
    ELSE FLOOR(500 + RAND() * 1500)
  END,
  DATE_ADD(CURDATE(), INTERVAL FLOOR(6 + RAND() * 18) MONTH)
FROM medicines m
CROSS JOIN pharmacies p
WHERE p.pharmacist_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM inventory i2 WHERE i2.medicine_id=m.id AND i2.pharmacy_id=p.id
  );

SELECT CONCAT('✅ Fix complete. Inventory rows: ', COUNT(*)) as result FROM inventory;

-- ================================================================
-- RESET ORDER IDs TO START FROM 1
-- Run this ONLY if you want to clear all test orders and start fresh
-- WARNING: This deletes ALL orders, messages, and order_items
-- ================================================================
-- Uncomment the lines below to reset (remove the -- at the start):

-- DELETE FROM messages;
-- DELETE FROM notifications;
-- DELETE FROM order_items;
-- DELETE FROM orders;
-- ALTER TABLE orders AUTO_INCREMENT = 1;
-- ALTER TABLE messages AUTO_INCREMENT = 1;
-- ALTER TABLE order_items AUTO_INCREMENT = 1;
-- SELECT 'Orders reset to start from #1' as result;

-- Reset order ID counter to start from 1 (run ONLY if you want to reset all orders)
-- WARNING: Only run this if you have no important order data
-- ALTER TABLE orders AUTO_INCREMENT = 1;

-- Safe alternative: just note that the next order will continue from current max
-- The ID number itself doesn't matter functionally - orders will increment correctly
SELECT 'Current max order ID:', MAX(id) FROM orders;
