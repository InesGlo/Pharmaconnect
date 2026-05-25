-- Fix pharmacist-pharmacy assignments based on email (safe even if IDs shifted)
USE pharmaconnect_db;

-- Reassign pharmacists to pharmacies by email match
UPDATE pharmacies SET pharmacist_id = (SELECT id FROM users WHERE email='marie@pharmaconnect.rw' LIMIT 1)
WHERE name='Musanze Central Pharmacy';

UPDATE pharmacies SET pharmacist_id = (SELECT id FROM users WHERE email='jean@pharmaconnect.rw' LIMIT 1)
WHERE name='Rubavu Road Pharmacy';

UPDATE pharmacies SET pharmacist_id = (SELECT id FROM users WHERE email='alice@pharmaconnect.rw' LIMIT 1)
WHERE name='Kinigi Pharmacy';

UPDATE pharmacies SET pharmacist_id = (SELECT id FROM users WHERE email='david@pharmaconnect.rw' LIMIT 1)
WHERE name='Cyuve Health Pharmacy';

UPDATE pharmacies SET pharmacist_id = (SELECT id FROM users WHERE email='grace@pharmaconnect.rw' LIMIT 1)
WHERE name='Kigali City Pharmacy';

UPDATE pharmacies SET pharmacist_id = (SELECT id FROM users WHERE email='patrick@pharmaconnect.rw' LIMIT 1)
WHERE name='Kimironko Health Pharmacy';

-- Add inventory for Musanze Central (marie's pharmacy) if empty
INSERT IGNORE INTO inventory (medicine_id, pharmacy_id, quantity, price, expiry_date)
SELECT m.id,
  (SELECT p.id FROM pharmacies p JOIN users u ON p.pharmacist_id=u.id WHERE u.email='marie@pharmaconnect.rw' LIMIT 1),
  FLOOR(RAND()*200+50),
  FLOOR(RAND()*3000+500),
  '2026-12-31'
FROM medicines m
WHERE NOT EXISTS (
  SELECT 1 FROM inventory i
  WHERE i.medicine_id=m.id
  AND i.pharmacy_id=(SELECT p.id FROM pharmacies p JOIN users u ON p.pharmacist_id=u.id WHERE u.email='marie@pharmaconnect.rw' LIMIT 1)
)
LIMIT 15;

-- Add inventory for Kigali City (grace's pharmacy) if empty
INSERT IGNORE INTO inventory (medicine_id, pharmacy_id, quantity, price, expiry_date)
SELECT m.id,
  (SELECT p.id FROM pharmacies p JOIN users u ON p.pharmacist_id=u.id WHERE u.email='grace@pharmaconnect.rw' LIMIT 1),
  FLOOR(RAND()*200+50),
  FLOOR(RAND()*3000+500),
  '2026-12-31'
FROM medicines m
WHERE NOT EXISTS (
  SELECT 1 FROM inventory i
  WHERE i.medicine_id=m.id
  AND i.pharmacy_id=(SELECT p.id FROM pharmacies p JOIN users u ON p.pharmacist_id=u.id WHERE u.email='grace@pharmaconnect.rw' LIMIT 1)
)
LIMIT 15;

SELECT 'Done! Pharmacists assigned and inventory seeded.' AS status;
