-- Seed data so that the Stock B module (BATCH + STOCK) can be tested before the Catalog and Warehouse modules exist.
-- Import AFTER schema.sql. The Catalog / Stock A teammates will replace these rows with their own CRUD.
USE pharmalink;

INSERT INTO category (name) VALUES ('Painkillers'), ('Antibiotics'), ('Vitamins');

INSERT INTO product (name, generic_name, form, dosage, category_id, requires_prescription, wholesale_price, pharmacy_price, public_price) VALUES
 ('Doliprane 500', 'Paracetamol', 'tablet', '500 mg', 1, 0, 1.200, 1.500, 1.900),
 ('Augmentin 1g',  'Amoxicillin/Clavulanate', 'tablet', '1 g', 2, 1, 9.000, 10.500, 12.400),
 ('Vitamine C 1000', 'Ascorbic acid', 'effervescent', '1000 mg', 3, 0, 4.000, 5.000, 6.500),
 ('Ibuprofene 400', 'Ibuprofen', 'tablet', '400 mg', 1, 0, 2.100, 2.600, 3.300);

-- organizations of schema.sql : 2 = MedSupply (supplier), 3 = Pharmacie El Manar, 4 = Pharmacie Lac 2
INSERT INTO warehouse (organization_id, name, address, city) VALUES
 (2, 'Tunis depot', 'Zone industrielle Ben Arous', 'Tunis'),
 (2, 'Sfax depot',  'Route de Gabes km 3', 'Sfax'),
 (3, 'Shop storage', 'Rue du Lac', 'La Marsa');

-- dates are relative to today so the expiry alerts always have something to show
INSERT INTO batch (product_id, batch_number, manufacture_date, expiry_date) VALUES
 (1, 'D-2501', DATE_SUB(CURDATE(), INTERVAL 600 DAY), DATE_ADD(CURDATE(), INTERVAL 45 DAY)),    -- expiring soon
 (1, 'D-2508', DATE_SUB(CURDATE(), INTERVAL 100 DAY), DATE_ADD(CURDATE(), INTERVAL 500 DAY)),   -- fine
 (2, 'A-1190', DATE_SUB(CURDATE(), INTERVAL 700 DAY), DATE_SUB(CURDATE(), INTERVAL 10 DAY)),    -- expired
 (2, 'A-1301', DATE_SUB(CURDATE(), INTERVAL 90 DAY),  DATE_ADD(CURDATE(), INTERVAL 400 DAY)),
 (3, 'V-0777', DATE_SUB(CURDATE(), INTERVAL 200 DAY), DATE_ADD(CURDATE(), INTERVAL 120 DAY)),
 (4, 'I-3310', DATE_SUB(CURDATE(), INTERVAL 150 DAY), DATE_ADD(CURDATE(), INTERVAL 700 DAY));

INSERT INTO stock (organization_id, warehouse_id, batch_id, quantity) VALUES
 (2, 1, 1, 120), (2, 2, 1, 40), (2, 1, 2, 300),
 (2, 1, 3, 25),  (2, 1, 4, 80),
 (2, 2, 5, 60),  (2, 2, 6, 150),
 (3, 3, 2, 50),  (3, 3, 6, 20);

-- Bonus entity SHORTAGE_REPORT : two sample reports from Pharmacie El Manar (org 3, member sami)
INSERT INTO shortage_report (product_id, organization_id, reported_by, quantity_needed, note, status)
SELECT 3, 3, m.id, 200, 'Running low, many prescriptions this week', 'open'
FROM membership m INNER JOIN `user` u ON u.id = m.user_id WHERE u.email = 'sami@manar.tn' LIMIT 1;
INSERT INTO shortage_report (product_id, organization_id, reported_by, quantity_needed, note, status, resolved_at)
SELECT 4, 3, m.id, 50, 'Delivered last Friday', 'resolved', NOW()
FROM membership m INNER JOIN `user` u ON u.id = m.user_id WHERE u.email = 'sami@manar.tn' LIMIT 1;
