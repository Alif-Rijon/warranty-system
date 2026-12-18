-- =====================================================================
-- seed.sql - sample data for testing (run AFTER schema.sql)
-- Every account's password is: 123456
-- Demo logins: admin@warrantydesk.com, officer@warrantydesk.com,
--              technician@warrantydesk.com, customer@warrantydesk.com
-- =====================================================================
 
USE warranty_db;
 
-- ---------------------------------------------------------------------
-- users (ids are written by hand so the foreign keys below are easy to read)
--   1      admin
--   2 - 4  officers      (4 is deactivated)
--   5 - 8  technicians
--   9 - 17 customers
-- password_hash = password_hash('123456', PASSWORD_DEFAULT) made in PHP
-- ---------------------------------------------------------------------
INSERT INTO users (user_id, full_name, email, password_hash, role, phone, address, account_status) VALUES
(1,  'System Administrator', 'admin@warrantydesk.com',      '$2y$10$YKYiKUSCCTJYxc5yQa//Rebdo6RPi/k7R77qnIPpGIKpUSTMHlMhW', 'admin',      '01700000001', 'Head Office, Gulshan, Dhaka', 'active'),
(2,  'Tanvir Hasan',         'officer@warrantydesk.com',    '$2y$10$/vIjgpIghE2ErodjlXkz8eBg/ar0h9UdiJhOpHpt7VUaw2hh.0MES', 'officer',    '01712345678', 'Dhanmondi, Dhaka',            'active'),
(3,  'Mitu Akter',           'mitu@warrantydesk.com',       '$2y$10$aZMSs.M5nDBjsyskNjDzpuZcYs5cNk8PvfALllXnjNMmvtk8UzUie', 'officer',    '01811223344', 'Uttara, Dhaka',               'active'),
(4,  'Jahid Islam',          'jahid@warrantydesk.com',      '$2y$10$F6Hzpq3DJOdhtgrckctY9.yExVUIoMp0x/PkRe5EfC6jVUDEFvmu2', 'officer',    '01799887766', 'Mirpur, Dhaka',               'deactivated'),
(5,  'Rahim Uddin',          'technician@warrantydesk.com', '$2y$10$5aBFtjntMdFBv3O//aKAp.3Xv1qZK2kpajrQKDISa/82Br5dFASim', 'technician', '01911556677', 'Mohammadpur, Dhaka',          'active'),
(6,  'Nabila Khan',          'nabila@warrantydesk.com',     '$2y$10$HtVeluThkn12WziBS4oL.uA6H0n5c7F.B7W9t7CiJZV9y.Jsfau3q', 'technician', '01611889900', 'Banani, Dhaka',               'active'),
(7,  'Sohel Ahmed',          'sohel@warrantydesk.com',      '$2y$10$rkP87Rta4qwvbm18Sti0W.PVk4D55MXV1ThcIkLzHKKOymk4UwxDS', 'technician', '01511224466', 'Badda, Dhaka',                'active'),
(8,  'Farhan Mahmud',        'farhan@warrantydesk.com',     '$2y$10$dFm7oUN4.Xu80fpDT0uyge9W0YFqgSllPADTgeeB/lSu79ULDB1w.', 'technician', '01311335577', 'Rampura, Dhaka',              'active'),
(9,  'Ayesha Siddika',       'customer@warrantydesk.com',   '$2y$10$dH59eAzr4fX7rfkW1CDJ.ezvs8Ow6wUJ5zfkuuaitNqLYrWcqmOMe', 'customer',   '01722334455', 'Bashundhara, Dhaka',          'active'),
(10, 'Karim Hossain',        'karim@example.com',           '$2y$10$/Rfij8lK97upcB68zff/nuEbotaYIePq6yE5rjsNIq46w9AHCvwRy', 'customer',   '01833445566', 'Farmgate, Dhaka',             'active'),
(11, 'Nusrat Jahan',         'nusrat@example.com',          '$2y$10$0Kkcq3nSFcHYP0BEJZdlp.tQbH8FiY0X2/4ZC94NcQdP4ccVeGHR6', 'customer',   '01944556677', 'Motijheel, Dhaka',            'active'),
(12, 'Imran Kabir',          'imran@example.com',           '$2y$10$g9s3XPpVCKmIzo7ac.Qv6.Io/U3cQC/6GjZAKI7N4KTiDxKSZVBwC', 'customer',   '01555667788', 'Khilgaon, Dhaka',             'active'),
(13, 'Sadia Rahman',         'sadia@example.com',           '$2y$10$khQyW5tCGGql9migI4tL3.VF/4mQLRx/nj5ZNOjGFMilJvvznWU5K', 'customer',   '01666778899', 'Tejgaon, Dhaka',              'active'),
(14, 'Arif Chowdhury',       'arif@example.com',            '$2y$10$54DZTO5SpLSZk0I53thGXOkhpgU8soPlSSn.xgmQiFE0POssraFz6', 'customer',   '01777889900', 'Lalmatia, Dhaka',             'active'),
(15, 'Tania Akter',          'tania@example.com',           '$2y$10$Rr/nEzYMCZ9Vj9jbMx8GEeB2ERY3EfWvr/n5wJ56d5WGKkE.G22fm', 'customer',   '01888990011', 'Shyamoli, Dhaka',             'active'),
(16, 'Rupa Das',             'rupa@example.com',            '$2y$10$VBS2CiTjJdG83SDK.Emnc.yOSnEopehHhn3m/jjFZ8Z3qBZnk4ld.', 'customer',   '01999001122', 'Wari, Dhaka',                 'active'),
(17, 'Mehedi Hasan',         'mehedi@example.com',          '$2y$10$gkVhL/punDbWHFbqtYHfSeJm3vJg3eGcw4/6NuKJ4/fNSZ0nxkFA.', 'customer',   '01300112233', 'Savar, Dhaka',                'active');
 
 
-- ---------------------------------------------------------------------
-- products
-- ---------------------------------------------------------------------
INSERT INTO products (product_id, name, brand, model, category, price, default_warranty_months) VALUES
(1, 'Samsung 55" QLED TV',       'Samsung', 'QN55Q60D',     'Television',      89500.00, 24),
(2, 'Walton Frost Refrigerator', 'Walton',  'WFE-3X9-GDEL', 'Refrigerator',    62990.00, 48),
(3, 'LG Front Load Washer',      'LG',      'FV1409S4W',    'Washing Machine', 78000.00, 24),
(4, 'Gree 1.5 Ton Inverter AC',  'Gree',    'GS-18XFV32',   'Air Conditioner', 68900.00, 36),
(5, 'HP Laptop 15',              'HP',      '15-FD0123TU',  'Laptop',          72500.00, 12),
(6, 'Xiaomi Redmi Note 13',      'Xiaomi',  '23129RAA4G',   'Mobile Phone',    24999.00, 12);
 
 
-- ---------------------------------------------------------------------
-- warranties
-- expiry_date = purchase_date + warranty_months (month-end rule:
-- 31 Jan + 1 month = 28/29 Feb). In the app, PHP will calculate it
-- when an officer registers a warranty.
-- ---------------------------------------------------------------------
INSERT INTO warranties (warranty_id, customer_id, product_id, created_by, serial_number, invoice_no, purchase_date, warranty_months, expiry_date) VALUES
(1,  9,  1, 2, 'SN-2024-001302', 'INV-24-1302', '2024-12-28', 24, '2026-12-28'),
(2,  10, 5, 2, 'SN-2026-000108', 'INV-26-0108', '2026-01-08', 12, '2027-01-08'),
(3,  11, 4, 3, 'SN-2024-000415', 'INV-24-0415', '2024-01-20', 36, '2027-01-20'),
(4,  16, 2, 2, 'SN-2022-002020', 'INV-22-2020', '2022-12-10', 48, '2026-12-10'),
(5,  12, 6, 3, 'SN-2025-001190', 'INV-25-1190', '2025-06-10', 12, '2026-06-10'),
(6,  13, 3, 2, 'SN-2024-000998', 'INV-24-0998', '2024-08-31', 24, '2026-08-31'),
(7,  17, 3, 3, 'SN-2024-001655', 'INV-24-1655', '2024-09-30', 24, '2026-09-30'),
(8,  14, 5, 2, 'SN-2026-000312', 'INV-26-0312', '2026-01-31', 12, '2027-01-31'),
(9,  15, 2, 3, 'SN-2025-000764', 'INV-25-0764', '2025-03-15', 24, '2027-03-15'),
(10, 9,  1, 2, 'SN-2026-004821', 'INV-26-4821', '2026-10-19', 24, '2028-10-19'),
(11, 10, 2, 2, 'SN-2025-002210', 'INV-25-2210', '2025-05-20', 48, '2029-05-20'),
(12, 11, 3, 3, 'SN-2025-001875', 'INV-25-1875', '2025-07-14', 24, '2027-07-14'),
(13, 12, 5, 2, 'SN-2026-003390', 'INV-26-3390', '2026-02-28', 12, '2027-02-28'),
(14, 13, 4, 3, 'SN-2025-000932', 'INV-25-0932', '2025-04-05', 36, '2028-04-05'),
(15, 14, 6, 2, 'SN-2026-005120', 'INV-26-5120', '2026-03-31', 12, '2027-03-31'),
(16, 15, 1, 3, 'SN-2025-001144', 'INV-25-1144', '2025-01-31', 24, '2027-01-31');
 
 
-- ---------------------------------------------------------------------
-- claims (ids start at 1045 so they show as CLM-1045 ... CLM-1051)
-- ---------------------------------------------------------------------
INSERT INTO claims (claim_id, warranty_id, customer_id, assigned_technician_id, claim_date, problem_description, status, service_note, resolved_date) VALUES
(1045, 16, 15, 5,    '2026-10-28', 'Screen cracked after a fall.',     'Rejected',   'Physical damage is not covered by the warranty.', '2026-10-30'),
(1046, 15, 14, 7,    '2026-11-02', 'Touch screen not responding.',     'Repaired',   'Touch digitizer replaced.',                       '2026-11-06'),
(1047, 14, 13, 8,    '2026-11-08', 'Water leaking from indoor unit.',  'In Service', NULL, NULL),
(1048, 13, 12, 6,    '2026-11-10', 'Battery not charging.',            'In Service', NULL, NULL),
(1049, 12, 11, 5,    '2026-11-12', 'Drum does not spin.',              'Pending',    NULL, NULL),
(1050, 11, 10, NULL, '2026-11-14', 'Not cooling properly.',            'Pending',    NULL, NULL),
(1051, 10, 9,  NULL, '2026-11-15', 'No picture, but sound works.',     'Pending',    NULL, NULL);
 
 
-- ---------------------------------------------------------------------
-- service_logs (technician work history)
-- ---------------------------------------------------------------------
INSERT INTO service_logs (claim_id, technician_id, diagnosis, repair_action, parts_used, created_at) VALUES
(1045, 5, 'Panel cracked from impact; no electrical fault.', 'Claim rejected: physical damage.',      NULL,                  '2026-10-30 11:20:00'),
(1046, 7, 'Faulty touch digitizer.',                          'Replaced the touch digitizer.',         'Touch digitizer x1',  '2026-11-05 15:40:00'),
(1047, 8, 'Drain pipe blocked.',                              'Cleaning the drain line.',              NULL,                  '2026-11-10 10:05:00'),
(1048, 6, 'Battery does not hold charge.',                    'Replacement battery ordered.',          'Battery (on order)',  '2026-11-11 14:30:00');