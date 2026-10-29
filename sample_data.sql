-- =====================================================================
--  OPTIONAL demo data for testing (import AFTER database.sql)
--  Demo business owner:  owner@example.com  /  Owner@123
--  Dates are relative to the day you import, so you immediately get
--  an expired licence, licences expiring soon and an active one.
-- =====================================================================
USE bizpermit;

INSERT IGNORE INTO users (full_name, email, password_hash, role) VALUES
('Amina Wanjiru', 'owner@example.com', '$2y$12$Y6XSA60gdkD8jZ49cL12xOjS/NhbVwMnGASzCbCDA2R1Wt3ya194.', 'business');
SET @u := (SELECT user_id FROM users WHERE email = 'owner@example.com');

INSERT INTO businesses (user_id, business_name, business_activity, location) VALUES
(@u, 'Amina Fresh Groceries', 'Retail - groceries', 'Githurai 45, Nairobi');
SET @b1 := LAST_INSERT_ID();
INSERT INTO businesses (user_id, business_name, business_activity, location) VALUES
(@u, 'Wanjiru Tailoring', 'Tailoring and fashion', 'Kariokor Market, Nairobi');
SET @b2 := LAST_INSERT_ID();

INSERT INTO licenses (business_id, type_id, license_number, issue_date, expiry_date) VALUES
(@b1, (SELECT type_id FROM license_types WHERE type_name = 'Single Business Permit' LIMIT 1),
      'SBP-2025-00412', DATE_SUB(CURDATE(), INTERVAL 11 MONTH), DATE_ADD(CURDATE(), INTERVAL 12 DAY));
SET @l1 := LAST_INSERT_ID();
INSERT INTO licenses (business_id, type_id, license_number, issue_date, expiry_date) VALUES
(@b1, (SELECT type_id FROM license_types WHERE type_name = 'Health Certificate' LIMIT 1),
      'HC-2025-7781', DATE_SUB(CURDATE(), INTERVAL 13 MONTH), DATE_SUB(CURDATE(), INTERVAL 20 DAY));
INSERT INTO licenses (business_id, type_id, license_number, issue_date, expiry_date) VALUES
(@b2, (SELECT type_id FROM license_types WHERE type_name = 'Single Business Permit' LIMIT 1),
      'SBP-2026-00977', DATE_SUB(CURDATE(), INTERVAL 2 MONTH), DATE_ADD(CURDATE(), INTERVAL 10 MONTH));
INSERT INTO licenses (business_id, type_id, license_number, issue_date, expiry_date) VALUES
(@b2, (SELECT type_id FROM license_types WHERE type_name = 'Fire Safety Certificate' LIMIT 1),
      'FSC-2026-1203', DATE_SUB(CURDATE(), INTERVAL 5 MONTH), DATE_ADD(CURDATE(), INTERVAL 22 DAY));

INSERT INTO applications (license_id, reference_number, submission_date, status, follow_up_notes) VALUES
(@l1, 'NCC-REN-88213', DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Under Review', 'Paid renewal fee. Follow up at the county office on Friday.');

INSERT INTO issue_reports (business_id, license_id, description, status) VALUES
(@b1, @l1, 'The county portal shows my permit as unpaid even though I paid the renewal fee by M-Pesa.', 'Open');
