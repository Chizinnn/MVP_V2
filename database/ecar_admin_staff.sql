-- =====================================================================
-- ECAR MVP · Admin & Staff Back-Office Extension (ecar_mvp)
-- ---------------------------------------------------------------------
-- Import AFTER database/ecar_mvp.sql (phpMyAdmin > Import, or:
--   mysql -u root ecar_mvp < database/ecar_admin_staff.sql)
--
-- Additive & re-runnable: only ADD COLUMN IF NOT EXISTS, CREATE TABLE
-- IF NOT EXISTS and INSERT IGNORE. Existing customers and bookings are
-- never dropped or overwritten.
--
-- Backlog coverage (docs/ECar_MVP_US_AC_Final_Prioritised.docx):
--   US-36 Staff accounts & roles      -> users.staff_role / account_status,
--                                        staff_roles, role_permissions
--   US-37 Audit records               -> audit_logs
--   US-26 Vehicle & driver records    -> cars.make/model/mot_expiry,
--                                        drivers.licence_number/shift_*
--   US-25 Vehicle holds               -> vehicle_holds
--   US-05/06 Enquiries                -> enquiries, enquiry_messages
--   US-27a/b Booking notes & messages -> booking_notes, communications
--   US-12b/14/15 Booking channel      -> bookings.channel / created_by_staff_id
--   US-23 Reviews                     -> reviews
--   US-32a/b Reports & loyalty        -> COMPLETED bookings seed, users.vip_tag
--   US-33/34/35 Promotions            -> promo_campaigns, promo_redemptions,
--                                        users.marketing_opt_in
--
-- Demo staff logins (password for all: password123)
--   admin@ecar.co.uk      System Admin
--   manager@ecar.co.uk    Manager
--   staff@ecar.co.uk      Call Centre (existing account)
--   support@ecar.co.uk    Support
--   fleet@ecar.co.uk      Fleet Admin
--   ops@ecar.co.uk        Operations
--   marketing@ecar.co.uk  Marketing
--   driver@ecar.co.uk     Driver
--   suspended@ecar.co.uk  Suspended account (sign-in is blocked, US-36 AC6)
-- =====================================================================

USE `ecar_mvp`;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Extend existing tables
-- ---------------------------------------------------------------------
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `staff_role` VARCHAR(32) NULL DEFAULT NULL AFTER `role`,
  ADD COLUMN IF NOT EXISTS `account_status` ENUM('Active','Deactivated','Suspended') NOT NULL DEFAULT 'Active' AFTER `staff_role`,
  ADD COLUMN IF NOT EXISTS `vip_tag` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `marketing_opt_in` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `must_change_password` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `last_login_at` DATETIME NULL DEFAULT NULL,
  ADD INDEX IF NOT EXISTS `idx_role_staff` (`role`, `staff_role`);

ALTER TABLE `cars`
  ADD COLUMN IF NOT EXISTS `make` VARCHAR(64) NOT NULL DEFAULT '' AFTER `name`,
  ADD COLUMN IF NOT EXISTS `model` VARCHAR(128) NOT NULL DEFAULT '' AFTER `make`,
  ADD COLUMN IF NOT EXISTS `mot_expiry` DATE NULL DEFAULT NULL AFTER `registration_plate`,
  ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NULL DEFAULT NULL;

ALTER TABLE `drivers`
  ADD COLUMN IF NOT EXISTS `user_id` INT NULL DEFAULT NULL AFTER `car_id`,
  ADD COLUMN IF NOT EXISTS `licence_number` VARCHAR(32) NULL DEFAULT NULL AFTER `phone`,
  ADD COLUMN IF NOT EXISTS `shift_days` VARCHAR(64) NOT NULL DEFAULT 'Mon-Fri',
  ADD COLUMN IF NOT EXISTS `shift_hours` VARCHAR(32) NOT NULL DEFAULT '07:00-19:00',
  ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NULL DEFAULT NULL,
  ADD UNIQUE INDEX IF NOT EXISTS `uq_driver_licence` (`licence_number`);

ALTER TABLE `bookings`
  ADD COLUMN IF NOT EXISTS `channel` VARCHAR(16) NOT NULL DEFAULT 'ONLINE' AFTER `type`,
  ADD COLUMN IF NOT EXISTS `created_by_staff_id` INT NULL DEFAULT NULL AFTER `channel`,
  ADD COLUMN IF NOT EXISTS `completed_at` DATETIME NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `cancel_reason` VARCHAR(255) NOT NULL DEFAULT '',
  ADD INDEX IF NOT EXISTS `idx_channel_status` (`channel`, `status`);

-- ---------------------------------------------------------------------
-- 2. Roles & access control (US-36 AC3/AC4)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `staff_roles` (
  `code` VARCHAR(32) NOT NULL,
  `label` VARCHAR(64) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `staff_roles` (`code`, `label`, `description`, `sort_order`) VALUES
('admin',       'System Admin', 'Manages staff accounts, roles and audit records.',            1),
('manager',     'Manager',      'Fleet reports, loyal customers and VIP tagging.',             2),
('call_centre', 'Call Centre',  'Verifies callers and creates phone bookings.',                3),
('support',     'Support',      'Handles the customer enquiry inbox.',                         4),
('fleet_admin', 'Fleet Admin',  'Maintains vehicle and driver records.',                       5),
('operations',  'Operations',   'Monitors dispatch, availability and driver status.',          6),
('marketing',   'Marketing',    'Runs promotional campaigns and reads loyalty insights.',      7),
('driver',      'Driver',       'Views own allocated trips.',                                  8);

-- One row = this role may open this back-office section
CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_code` VARCHAR(32) NOT NULL,
  `section` VARCHAR(32) NOT NULL,
  `can_edit` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`role_code`, `section`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `role_permissions` (`role_code`, `section`, `can_edit`) VALUES
('admin','dashboard',1),('admin','call_centre',1),('admin','bookings',1),('admin','enquiries',1),
('admin','fleet',1),('admin','reports',1),('admin','staff',1),('admin','audit',1),
('manager','dashboard',1),('manager','bookings',0),('manager','fleet',0),('manager','reports',1),
('call_centre','dashboard',1),('call_centre','call_centre',1),('call_centre','bookings',1),('call_centre','enquiries',1),
('support','dashboard',1),('support','bookings',1),('support','enquiries',1),
('fleet_admin','dashboard',1),('fleet_admin','fleet',1),
('operations','dashboard',1),('operations','bookings',1),('operations','fleet',0),
('marketing','dashboard',1),('marketing','reports',0),
('driver','dashboard',1);

-- ---------------------------------------------------------------------
-- 3. Audit trail (US-37, US-12a AC3, US-27a AC4)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `actor_user_id` INT NULL DEFAULT NULL,
  `actor_name` VARCHAR(255) NOT NULL DEFAULT 'System',
  `actor_role` VARCHAR(32) NOT NULL DEFAULT '',
  `action` VARCHAR(64) NOT NULL,
  `area` VARCHAR(32) NOT NULL,
  `target_type` VARCHAR(32) NOT NULL DEFAULT '',
  `target_id` VARCHAR(64) NOT NULL DEFAULT '',
  `details` TEXT NULL,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_area_time` (`area`, `created_at`),
  KEY `idx_audit_actor` (`actor_user_id`),
  KEY `idx_audit_target` (`target_type`, `target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Enquiries (US-05, US-06)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `enquiries` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `ticket_code` VARCHAR(16) NOT NULL,
  `user_id` INT NULL DEFAULT NULL,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(50) NOT NULL DEFAULT '',
  `category` ENUM('General','Booking','Payment','Lost Property','Complaint','Corporate') NOT NULL DEFAULT 'General',
  `booking_ref` VARCHAR(32) NOT NULL DEFAULT '',
  `subject` VARCHAR(255) NOT NULL DEFAULT '',
  `message` TEXT NOT NULL,
  `status` ENUM('Open','In Progress','Resolved') NOT NULL DEFAULT 'Open',
  `priority` ENUM('Normal','High') NOT NULL DEFAULT 'Normal',
  `assignee_staff_id` INT NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NULL DEFAULT NULL,
  `resolved_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ticket_code` (`ticket_code`),
  KEY `idx_enquiry_status` (`status`, `priority`),
  KEY `idx_enquiry_assignee` (`assignee_staff_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `enquiry_messages` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `enquiry_id` INT NOT NULL,
  `sender_type` ENUM('customer','staff') NOT NULL,
  `staff_id` INT NULL DEFAULT NULL,
  `body` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_msg_enquiry` (`enquiry_id`),
  CONSTRAINT `fk_msg_enquiry` FOREIGN KEY (`enquiry_id`) REFERENCES `enquiries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Booking support (US-27a notes, US-27b / US-18 communications)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `booking_notes` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `booking_ref` VARCHAR(32) NOT NULL,
  `staff_id` INT NULL DEFAULT NULL,
  `note` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_note_booking` (`booking_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `communications` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `booking_ref` VARCHAR(32) NOT NULL DEFAULT '',
  `user_id` INT NULL DEFAULT NULL,
  `staff_id` INT NULL DEFAULT NULL,
  `channel` ENUM('EMAIL','SMS') NOT NULL DEFAULT 'EMAIL',
  `recipient` VARCHAR(255) NOT NULL DEFAULT '',
  `subject` VARCHAR(255) NOT NULL DEFAULT '',
  `body` TEXT NOT NULL,
  `delivery_status` ENUM('Sent','Delivered','Failed') NOT NULL DEFAULT 'Sent',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comm_booking` (`booking_ref`),
  KEY `idx_comm_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. Vehicle holds by staff (US-25)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vehicle_holds` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `car_id` VARCHAR(64) NOT NULL,
  `staff_id` INT NOT NULL,
  `hold_until` DATETIME NOT NULL,
  `status` ENUM('Active','Released','Converted','Expired') NOT NULL DEFAULT 'Active',
  `booking_ref` VARCHAR(32) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hold_car_status` (`car_id`, `status`),
  CONSTRAINT `fk_hold_car` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. Journey reviews (US-23)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `booking_ref` VARCHAR(32) NOT NULL,
  `user_id` INT NOT NULL,
  `car_id` VARCHAR(64) NOT NULL DEFAULT '',
  `driver_id` INT NULL DEFAULT NULL,
  `rating_driver` TINYINT NOT NULL,
  `rating_vehicle` TINYINT NOT NULL,
  `rating_overall` TINYINT NOT NULL,
  `comment` VARCHAR(500) NOT NULL DEFAULT '',
  `complaint_tags` VARCHAR(255) NOT NULL DEFAULT '',
  `is_anonymous` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_review_booking` (`booking_ref`),
  KEY `idx_review_car` (`car_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. Promotions (US-33a, US-34)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `promo_campaigns` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(32) NOT NULL,
  `discount_type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  `discount_value` DECIMAL(10,2) NOT NULL,
  `start_date` DATE NOT NULL,
  `expiry_date` DATE NOT NULL,
  `usage_limit` INT NOT NULL DEFAULT 100,
  `redemptions` INT NOT NULL DEFAULT 0,
  `min_fare` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('Active','Paused','Terminated','Limit Reached') NOT NULL DEFAULT 'Active',
  `created_by_staff_id` INT NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_promo_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `promo_redemptions` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `campaign_id` INT NOT NULL,
  `booking_ref` VARCHAR(32) NOT NULL,
  `user_id` INT NOT NULL,
  `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_redemption_booking` (`booking_ref`),
  CONSTRAINT `fk_redemption_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `promo_campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- SEED DATA
-- =====================================================================

-- ---------------------------------------------------------------------
-- 9. Staff accounts (bcrypt of "password123")
-- ---------------------------------------------------------------------
SET @demo_hash = '$2y$10$gs4/OQTXbBnGaDmEtbyFcezKxQn3XU5YkR21JN6.sNetl3hmc7aZy';

INSERT IGNORE INTO `users`
  (`full_name`, `email`, `phone`, `address`, `dob`, `role`, `staff_role`, `account_status`, `password_hash`, `is_active`)
VALUES
('Amelia Hart',      'admin@ecar.co.uk',     '020 7946 0901', 'ECAR HQ, Canary Wharf, London',          '1987-03-12', 'staff', 'admin',       'Active',    @demo_hash, 1),
('George Smith',     'manager@ecar.co.uk',   '020 7946 0902', 'ECAR HQ, Canary Wharf, London',          '1979-06-30', 'staff', 'manager',     'Active',    @demo_hash, 1),
('Priya Shah',       'support@ecar.co.uk',   '020 7946 0903', 'ECAR Call Centre, Canary Wharf, London', '1994-11-02', 'staff', 'support',     'Active',    @demo_hash, 1),
('Daniel Price',     'fleet@ecar.co.uk',     '020 7946 0904', 'ECAR Depot, Park Royal, London',         '1985-01-21', 'staff', 'fleet_admin', 'Active',    @demo_hash, 1),
('Grace Owens',      'ops@ecar.co.uk',       '020 7946 0905', 'ECAR Control Centre, Canary Wharf',      '1991-09-14', 'staff', 'operations',  'Active',    @demo_hash, 1),
('Chloe Adams',      'marketing@ecar.co.uk', '020 7946 0906', 'ECAR HQ, Canary Wharf, London',          '1996-04-08', 'staff', 'marketing',   'Active',    @demo_hash, 1),
('Arthur Pendelton', 'driver@ecar.co.uk',    '+44 7700 901001', 'Hounslow, London',                     '1982-02-17', 'staff', 'driver',      'Active',    @demo_hash, 1),
('Tom Riley',        'suspended@ecar.co.uk', '020 7946 0909', 'ECAR Call Centre, Canary Wharf, London', '1993-07-25', 'staff', 'call_centre', 'Suspended', @demo_hash, 1);

-- Existing staff account from ecar_mvp.sql becomes a Call Centre agent
UPDATE `users` SET `staff_role` = 'call_centre'
WHERE `role` = 'staff' AND (`staff_role` IS NULL OR `staff_role` = '');

-- Link the driver login to the S-Class chauffeur record
UPDATE `drivers` d JOIN `users` u ON u.`email` = 'driver@ecar.co.uk'
SET d.`user_id` = u.`id`
WHERE d.`car_id` = 'mercedes-s-class' AND d.`user_id` IS NULL;

-- ---------------------------------------------------------------------
-- 10. Extra customers (loyalty tiers, marketing opt-in)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `users`
  (`full_name`, `email`, `phone`, `address`, `dob`, `card_number`, `card_expiry`, `role`, `password_hash`, `is_active`, `marketing_opt_in`)
VALUES
('James Walker', 'james.walker@example.com', '+44 7700 900601', '14 Kensington High Street, London', '1990-02-11', '5555', '09/28', 'customer', @demo_hash, 1, 1),
('Emma Taylor',  'emma.taylor@example.com',  '+44 7700 900602', '8 Canary Wharf, London',            '1988-12-03', '1881', '04/27', 'customer', @demo_hash, 1, 1),
('Noah Patel',   'noah.patel@example.com',   '+44 7700 900603', '22 Camden High Street, London',     '1999-07-19', '',     '',      'customer', @demo_hash, 1, 0),
('Lily Evans',   'lily.evans@example.com',   '+44 7700 900604', '5 Greenwich Church Street, London', '2001-05-27', '3782', '11/29', 'customer', @demo_hash, 1, 1);

UPDATE `users` SET `marketing_opt_in` = 1 WHERE `email` = 'demo@ecar.co.uk';

-- ---------------------------------------------------------------------
-- 11. Fleet records: hourly tariff sync, make/model, MOT (US-26)
-- ---------------------------------------------------------------------
-- (car_id, self-drive hourly, chauffeur hourly, make, model, MOT days from today)
CREATE TEMPORARY TABLE `tmp_fleet` (
  `id` VARCHAR(64), `gross` DECIMAL(10,2), `chauf` DECIMAL(10,2),
  `make` VARCHAR(64), `model` VARCHAR(128), `mot_days` INT
);
INSERT INTO `tmp_fleet` VALUES
('audi-a4-sline',11.00,51.00,'Audi','A4 S-Line Black Edition',210),
('audi-a6-avant',15.00,55.00,'Audi','A6 Avant',320),
('bmw-3-touring',13.00,53.00,'BMW','3 Series Touring',18),
('bmw-5-series',14.00,55.00,'BMW','5 Series M-Sport',260),
('bmw-7-series',88.00,88.00,'BMW','7 Series Excellence',400),
('bmw-i5-edrive',18.00,65.00,'BMW','i5 eDrive40 M-Sport',390),
('ford-tourneo',16.00,62.00,'Ford','Tourneo Custom Executive',150),
('hyundai-staria',16.00,60.00,'Hyundai','Staria Lounge',330),
('kia-ev6',14.00,54.00,'Kia','EV6 GT-Line AWD',190),
('lexus-es-300h',13.00,52.00,'Lexus','ES 300h Takumi',280),
('mercedes-c-estate',14.00,54.00,'Mercedes-Benz','C-Class Estate',240),
('mercedes-e-class',58.00,58.00,'Mercedes-Benz','E-Class',300),
('mercedes-eqv',78.00,78.00,'Mercedes-Benz','EQV',360),
('mercedes-s-class',85.00,85.00,'Mercedes-Benz','S-Class',420),
('mercedes-v-class',75.00,75.00,'Mercedes-Benz','V-Class',25),
('polestar-2',13.00,53.00,'Polestar','2 Long Range',350),
('range-rover-autobiography',95.00,95.00,'Land Rover','Range Rover Autobiography LWB',410),
('skoda-superb',11.00,51.00,'Skoda','Superb Executive',-6),
('tesla-model-3',13.00,53.00,'Tesla','Model 3 Highland',300),
('tesla-model-y',15.00,58.00,'Tesla','Model Y Long Range',340),
('toyota-camry',10.00,50.00,'Toyota','Camry Hybrid',230),
('volvo-v90',15.00,55.00,'Volvo','V90 Cross Country',270),
('vw-multivan',17.00,65.00,'Volkswagen','Multivan T7',310),
('vw-passat-estate',12.00,52.00,'Volkswagen','Passat Estate',200);

-- Prices are only replaced while the DB still holds the old DAILY tariff
-- (Camry > £25); make/model/MOT are only filled when empty, so admin edits survive a re-import.
SET @has_daily_tariff = COALESCE((SELECT `gross_price` > 25 FROM `cars` WHERE `id` = 'toyota-camry' LIMIT 1), 0);
UPDATE `cars` c JOIN `tmp_fleet` t ON t.`id` = c.`id`
SET c.`gross_price` = IF(@has_daily_tariff, t.`gross`, c.`gross_price`),
    c.`chauffeur_price` = IF(@has_daily_tariff, t.`chauf`, c.`chauffeur_price`),
    c.`make` = IF(c.`make` = '', t.`make`, c.`make`),
    c.`model` = IF(c.`model` = '', t.`model`, c.`model`),
    c.`mot_expiry` = COALESCE(c.`mot_expiry`, CURDATE() + INTERVAL t.`mot_days` DAY);
DROP TEMPORARY TABLE `tmp_fleet`;

-- Skoda's MOT has lapsed -> kept off the road until renewed (US-25 AC2, US-26 AC6)
UPDATE `cars` SET `status` = 'Maintenance'
WHERE `id` = 'skoda-superb' AND `mot_expiry` < CURDATE() AND `status` = 'Available';

-- Driver licence numbers (UK format) and shifts
UPDATE `drivers` SET
  `licence_number` = COALESCE(`licence_number`, CONCAT(
      UPPER(RPAD(LEFT(REPLACE(SUBSTRING_INDEX(`full_name`, ' ', -1), '-', ''), 5), 5, '9')),
      LPAD(`id` * 7 % 100, 2, '0'), '0', LPAD(`id`, 3, '0'),
      UPPER(LEFT(`full_name`, 1)), 'X', LPAD(`id` % 10, 1, '0'), 'AB')),
  `shift_days` = IF(`id` % 3 = 0, 'Wed-Sun', IF(`id` % 2 = 0, 'Mon-Fri', 'Thu-Mon')),
  `shift_hours` = IF(`id` % 2 = 0, '06:00-18:00', '10:00-22:00');

-- One TFL badge close to expiry for the amber warning (US-26 AC5)
UPDATE `drivers` SET `tfl_expiry` = CURDATE() + INTERVAL 21 DAY
WHERE `car_id` = 'mercedes-c-estate' AND `tfl_expiry` > CURDATE() + INTERVAL 60 DAY;

-- ---------------------------------------------------------------------
-- 12. Historic bookings for reports & loyalty tiers (US-32a, US-32b)
--     Dates are relative to the import day so "Last 30 days" has data.
-- ---------------------------------------------------------------------
CREATE TEMPORARY TABLE `tmp_hist` (
  `ref` VARCHAR(32), `email` VARCHAR(255), `car_id` VARCHAR(64), `svc` VARCHAR(16),
  `days_ago` INT, `start_t` CHAR(5), `hrs` INT, `pickup` VARCHAR(255), `dropoff` VARCHAR(255),
  `channel` VARCHAR(16), `status` VARCHAR(32)
);
INSERT INTO `tmp_hist` VALUES
-- Oliver Bennett (demo) -> Gold (10 completed)
('PHC-H0101','demo@ecar.co.uk','tesla-model-y','self_drive',62,'09:00',4,'221B Baker Street, London','221B Baker Street, London','ONLINE','COMPLETED'),
('LDN-H0102','demo@ecar.co.uk','mercedes-s-class','chauffeur',55,'07:30',3,'Heathrow Airport (LHR)','The Savoy, Strand, London','ONLINE','COMPLETED'),
('PHC-H0103','demo@ecar.co.uk','polestar-2','self_drive',48,'10:00',6,'London Paddington Station','London Paddington Station','ONLINE','COMPLETED'),
('PHC-H0104','demo@ecar.co.uk','tesla-model-y','self_drive',41,'08:00',5,'221B Baker Street, London','Canary Wharf, London','ONLINE','COMPLETED'),
('LDN-H0105','demo@ecar.co.uk','bmw-7-series','chauffeur',34,'18:00',3,'Canary Wharf, London','Heathrow Airport (LHR)','ONLINE','COMPLETED'),
('PHC-H0106','demo@ecar.co.uk','kia-ev6','self_drive',27,'09:30',4,'London Euston Station','London Euston Station','ONLINE','COMPLETED'),
('PHC-H0107','demo@ecar.co.uk','tesla-model-y','self_drive',20,'11:00',8,'221B Baker Street, London','221B Baker Street, London','ONLINE','COMPLETED'),
('LDN-H0108','demo@ecar.co.uk','mercedes-e-class','chauffeur',14,'06:30',3,'Oxford Street, London','Gatwick Airport (LGW)','CALL_CENTRE','COMPLETED'),
('PHC-H0109','demo@ecar.co.uk','bmw-i5-edrive','self_drive',9,'13:00',5,'Canary Wharf, London','Canary Wharf, London','ONLINE','COMPLETED'),
('PHC-H0110','demo@ecar.co.uk','tesla-model-3','self_drive',4,'09:00',4,'221B Baker Street, London','221B Baker Street, London','ONLINE','COMPLETED'),
-- Sophia Clarke -> Silver (6 completed, 1 cancelled)
('PHC-H0201','fail@ecar.co.uk','toyota-camry','self_drive',58,'08:00',4,'10 Downing Street, Westminster, London','10 Downing Street, Westminster, London','ONLINE','COMPLETED'),
('LDN-H0202','fail@ecar.co.uk','mercedes-v-class','chauffeur',45,'05:30',4,'Buckingham Palace, Westminster, London','Heathrow Airport (LHR)','ONLINE','COMPLETED'),
('PHC-H0203','fail@ecar.co.uk','vw-passat-estate','self_drive',37,'09:00',6,'London Victoria Station','London Victoria Station','ONLINE','COMPLETED'),
('PHC-H0204','fail@ecar.co.uk','toyota-camry','self_drive',29,'12:00',3,'10 Downing Street, Westminster, London','Covent Garden, London','CALL_CENTRE','COMPLETED'),
('LDN-H0205','fail@ecar.co.uk','range-rover-autobiography','chauffeur',18,'19:00',4,'Claridge''s, Mayfair, London','Wimbledon, London','ONLINE','COMPLETED'),
('PHC-H0206','fail@ecar.co.uk','volvo-v90','self_drive',8,'10:00',5,'London Waterloo Station','London Waterloo Station','ONLINE','COMPLETED'),
('PHC-H0207','fail@ecar.co.uk','audi-a4-sline','self_drive',6,'09:00',3,'Soho, London','Soho, London','ONLINE','CANCELLED'),
-- Bronze customers
('PHC-H0301','james.walker@example.com','lexus-es-300h','self_drive',33,'08:30',4,'South Kensington, London','South Kensington, London','ONLINE','COMPLETED'),
('LDN-H0302','james.walker@example.com','mercedes-eqv','chauffeur',16,'07:00',3,'Stratford, London','Stansted Airport (STN)','CALL_CENTRE','COMPLETED'),
('PHC-H0303','james.walker@example.com','bmw-3-touring','self_drive',3,'10:00',6,'South Kensington, London','South Kensington, London','ONLINE','COMPLETED'),
('LDN-H0401','emma.taylor@example.com','mercedes-s-class','chauffeur',24,'17:30',3,'Canary Wharf, London','The Ritz London, Piccadilly','ONLINE','COMPLETED'),
('LDN-H0402','emma.taylor@example.com','ford-tourneo','chauffeur',11,'06:00',4,'Canary Wharf, London','Gatwick Airport (LGW)','ONLINE','COMPLETED'),
('PHC-H0403','emma.taylor@example.com','audi-a6-avant','self_drive',2,'09:00',3,'Canary Wharf, London','Canary Wharf, London','ONLINE','CANCELLED'),
('PHC-H0501','noah.patel@example.com','toyota-camry','self_drive',12,'14:00',3,'Camden Town, London','Camden Town, London','CALL_CENTRE','COMPLETED'),
('LDN-H0601','lily.evans@example.com','vw-multivan','chauffeur',7,'08:00',5,'Greenwich, London','London City Airport (LCY)','ONLINE','COMPLETED');

INSERT IGNORE INTO `bookings`
  (`ref`, `user_id`, `user_email`, `car_id`, `type`, `channel`, `created_by_staff_id`, `service_title`,
   `pickup`, `dropoff`, `pickup_at`, `return_at`, `schedule`, `duration_label`, `vehicle_type`,
   `driver_name`, `driver_vehicle`, `payment_method`, `total_payable`, `status`, `status_label`,
   `locked_until`, `created_at`, `completed_at`, `cancel_reason`)
SELECT
  h.`ref`, u.`id`, u.`email`, c.`id`,
  IF(h.`svc` = 'chauffeur', 'Executive Chauffeur Drive', 'Self-Drive Car Rental'),
  h.`channel`,
  IF(h.`channel` = 'CALL_CENTRE', (SELECT s.`id` FROM `users` s WHERE s.`email` = 'staff@ecar.co.uk' LIMIT 1), NULL),
  CONCAT(IF(h.`svc` = 'chauffeur', 'Chauffeur · Hotel & City', 'Self-Drive Rental'), ' (', c.`name`, ')'),
  h.`pickup`, h.`dropoff`,
  DATE_FORMAT(TIMESTAMP(CURDATE() - INTERVAL h.`days_ago` DAY, h.`start_t`), '%Y-%m-%d %H:%i'),
  DATE_FORMAT(TIMESTAMP(CURDATE() - INTERVAL h.`days_ago` DAY, h.`start_t`) + INTERVAL h.`hrs` HOUR, '%Y-%m-%d %H:%i'),
  CONCAT(DATE_FORMAT(TIMESTAMP(CURDATE() - INTERVAL h.`days_ago` DAY, h.`start_t`), '%d/%m/%Y %H:%i'), ' → ',
         DATE_FORMAT(TIMESTAMP(CURDATE() - INTERVAL h.`days_ago` DAY, h.`start_t`) + INTERVAL h.`hrs` HOUR, '%d/%m/%Y %H:%i')),
  CONCAT(h.`hrs`, ' Hours Rental (', h.`hrs`, 'h)'),
  c.`name`,
  IF(h.`svc` = 'chauffeur', CONCAT(COALESCE(d.`full_name`, 'Chauffeur'), ' (', COALESCE(d.`tfl_badge_no`, 'TFL'), ')'),
                            CONCAT(u.`full_name`, ' (DVLA Verified)')),
  CONCAT(c.`name`, ' (', c.`registration_plate`, ')'),
  IF(h.`channel` = 'CALL_CENTRE', IF(h.`svc` = 'chauffeur', 'Pay to Driver', 'Pay at Pickup'), 'VISA •••• 4242'),
  ROUND(IF(h.`svc` = 'chauffeur', c.`chauffeur_price`, c.`gross_price`) * h.`hrs`
        * IF(h.`channel` = 'ONLINE', 0.85, 1) * 1.20, 2),
  h.`status`,
  IF(h.`status` = 'COMPLETED', 'Journey Completed', 'Booking Cancelled (Refunded)'),
  NULL,
  TIMESTAMP(CURDATE() - INTERVAL (h.`days_ago` + 3) DAY, '12:00'),
  IF(h.`status` = 'COMPLETED', TIMESTAMP(CURDATE() - INTERVAL h.`days_ago` DAY, h.`start_t`) + INTERVAL h.`hrs` HOUR, NULL),
  IF(h.`status` = 'CANCELLED', 'Change of travel plans', '')
FROM `tmp_hist` h
JOIN `users` u ON u.`email` = h.`email`
JOIN `cars` c ON c.`id` = h.`car_id`
LEFT JOIN `drivers` d ON d.`car_id` = c.`id`;
DROP TEMPORARY TABLE `tmp_hist`;

-- ---------------------------------------------------------------------
-- 13. Reviews for completed journeys (US-23)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `reviews`
  (`booking_ref`, `user_id`, `car_id`, `driver_id`, `rating_driver`, `rating_vehicle`, `rating_overall`, `comment`, `complaint_tags`, `is_anonymous`, `created_at`)
SELECT b.`ref`, b.`user_id`, b.`car_id`, d.`id`, r.`rd`, r.`rv`, r.`ro`, r.`cmt`, r.`tags`, r.`anon`, b.`completed_at` + INTERVAL 2 HOUR
FROM (
  SELECT 'LDN-H0102' ref, 5 rd, 5 rv, 5 ro, 'Arthur was waiting at arrivals with a sign. Flawless.' cmt, '' tags, 0 anon UNION ALL
  SELECT 'PHC-H0104', 5, 4, 5, 'Car was charged and spotless.', '', 0 UNION ALL
  SELECT 'LDN-H0105', 4, 5, 4, '', '', 1 UNION ALL
  SELECT 'LDN-H0202', 2, 4, 2, 'Driver arrived 15 minutes late for an early flight.', 'Late pickup', 0 UNION ALL
  SELECT 'LDN-H0205', 5, 5, 5, 'Superb evening service.', '', 0 UNION ALL
  SELECT 'PHC-H0301', 4, 4, 4, 'Smooth hybrid, easy collection.', '', 0 UNION ALL
  SELECT 'LDN-H0401', 5, 5, 5, 'Exactly what I needed after a long day.', '', 0 UNION ALL
  SELECT 'LDN-H0601', 3, 2, 3, 'Seats needed a clean.', 'Vehicle cleanliness', 1
) r
JOIN `bookings` b ON b.`ref` = r.`ref`
LEFT JOIN `drivers` d ON d.`car_id` = b.`car_id`;

-- ---------------------------------------------------------------------
-- 14. Enquiries & replies (US-05, US-06) - ages relative to NOW()
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `enquiries`
  (`ticket_code`, `user_id`, `name`, `email`, `phone`, `category`, `booking_ref`, `subject`, `message`, `status`, `priority`, `assignee_staff_id`, `created_at`, `updated_at`, `resolved_at`)
VALUES
('ENQ-10021', (SELECT id FROM users WHERE email = 'demo@ecar.co.uk' LIMIT 1), 'Oliver Bennett', 'demo@ecar.co.uk', '+44 7700 900123',
 'Booking', 'PHC-1FEE8', 'Child seat for upcoming rental', 'Hi, could you confirm whether a Group 1 child seat can be fitted to my upcoming BMW rental? My daughter is 3 years old.',
 'Open', 'High', NULL, NOW() - INTERVAL 3 HOUR, NULL, NULL),
('ENQ-10022', NULL, 'Hannah Brooks', 'hannah.brooks@example.com', '+44 7700 900777',
 'Corporate', '', 'Corporate account for 40 staff', 'We are looking to set up a corporate account for airport transfers for around 40 staff members each month. Do you offer invoicing?',
 'Open', 'Normal', NULL, NOW() - INTERVAL 14 HOUR, NULL, NULL),
('ENQ-10023', (SELECT id FROM users WHERE email = 'fail@ecar.co.uk' LIMIT 1), 'Sophia Clarke', 'fail@ecar.co.uk', '+44 7700 900456',
 'Complaint', 'LDN-H0202', 'Late pickup for my flight', 'My chauffeur arrived 15 minutes late and I nearly missed my flight from Heathrow. I would like this looked into, please.',
 'In Progress', 'Normal', (SELECT id FROM users WHERE email = 'support@ecar.co.uk' LIMIT 1), NOW() - INTERVAL 30 HOUR, NOW() - INTERVAL 26 HOUR, NULL),
('ENQ-10024', NULL, 'Marcus Lee', 'marcus.lee@example.com', '+44 7700 900888',
 'Lost Property', '', 'Left a laptop bag in the car', 'I believe I left a black laptop bag in a Tesla Model Y yesterday afternoon, collected from Paddington. Has it been handed in?',
 'Open', 'High', NULL, NOW() - INTERVAL 27 HOUR, NULL, NULL),
('ENQ-10025', (SELECT id FROM users WHERE email = 'james.walker@example.com' LIMIT 1), 'James Walker', 'james.walker@example.com', '+44 7700 900601',
 'Payment', 'PHC-H0301', 'VAT receipt request', 'Could you send me a VAT receipt for my Lexus rental last month? I need it for my expenses claim.',
 'Resolved', 'Normal', (SELECT id FROM users WHERE email = 'support@ecar.co.uk' LIMIT 1), NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 4 DAY),
('ENQ-10026', NULL, 'Ava Morgan', 'ava.morgan@example.com', '',
 'General', '', 'Do you cover Oxford?', 'Hello, do your chauffeurs do trips from Central London to Oxford for a day out? What would the price be for 6 people?',
 'Open', 'Normal', NULL, NOW() - INTERVAL 40 MINUTE, NULL, NULL);

INSERT INTO `enquiry_messages` (`enquiry_id`, `sender_type`, `staff_id`, `body`, `created_at`)
SELECT e.`id`, 'customer', NULL, e.`message`, e.`created_at`
FROM `enquiries` e
WHERE e.`ticket_code` IN ('ENQ-10021','ENQ-10022','ENQ-10023','ENQ-10024','ENQ-10025','ENQ-10026')
  AND NOT EXISTS (SELECT 1 FROM `enquiry_messages` m WHERE m.`enquiry_id` = e.`id`);

INSERT INTO `enquiry_messages` (`enquiry_id`, `sender_type`, `staff_id`, `body`, `created_at`)
SELECT e.`id`, 'staff', e.`assignee_staff_id`,
       'Hi James, your VAT receipt for booking PHC-H0301 has been emailed to you. Kind regards, Priya - ECAR Support',
       NOW() - INTERVAL 4 DAY
FROM `enquiries` e
WHERE e.`ticket_code` = 'ENQ-10025'
  AND NOT EXISTS (SELECT 1 FROM `enquiry_messages` m WHERE m.`enquiry_id` = e.`id` AND m.`sender_type` = 'staff');

-- ---------------------------------------------------------------------
-- 15. Booking notes & communications (US-27a, US-27b, US-18a)
-- ---------------------------------------------------------------------
INSERT INTO `booking_notes` (`booking_ref`, `staff_id`, `note`, `created_at`)
SELECT 'LDN-H0202', u.`id`, 'Customer called about late pickup. Driver delayed by M4 closure. Offered 10% goodwill code.', NOW() - INTERVAL 26 HOUR
FROM `users` u WHERE u.`email` = 'support@ecar.co.uk'
  AND NOT EXISTS (SELECT 1 FROM `booking_notes` WHERE `booking_ref` = 'LDN-H0202');

INSERT INTO `booking_notes` (`booking_ref`, `staff_id`, `note`, `created_at`)
SELECT 'PHC-1FEE8', u.`id`, 'Customer asked about a child seat - see ENQ-10021.', NOW() - INTERVAL 2 HOUR
FROM `users` u WHERE u.`email` = 'staff@ecar.co.uk'
  AND NOT EXISTS (SELECT 1 FROM `booking_notes` WHERE `booking_ref` = 'PHC-1FEE8');

INSERT INTO `communications` (`booking_ref`, `user_id`, `staff_id`, `channel`, `recipient`, `subject`, `body`, `delivery_status`, `created_at`)
SELECT b.`ref`, b.`user_id`, NULL, 'EMAIL', b.`user_email`, CONCAT('Booking confirmed · ', b.`ref`),
       CONCAT('Your booking ', b.`ref`, ' is confirmed. Free cancellation up to 24 hours before pick-up.'),
       'Delivered', b.`created_at`
FROM `bookings` b
WHERE b.`status` IN ('CONFIRMED','COMPLETED')
  AND NOT EXISTS (SELECT 1 FROM `communications` c WHERE c.`booking_ref` = b.`ref` AND c.`subject` LIKE 'Booking confirmed%');

INSERT INTO `communications` (`booking_ref`, `user_id`, `staff_id`, `channel`, `recipient`, `subject`, `body`, `delivery_status`, `created_at`)
SELECT 'LDN-H0202', u.`id`, s.`id`, 'SMS', u.`phone`, '',
       'ECAR: Sorry for the delay on your Heathrow transfer. Use code SORRY10 for 10% off your next trip.', 'Delivered', NOW() - INTERVAL 26 HOUR
FROM `users` u JOIN `users` s ON s.`email` = 'support@ecar.co.uk'
WHERE u.`email` = 'fail@ecar.co.uk'
  AND NOT EXISTS (SELECT 1 FROM `communications` WHERE `booking_ref` = 'LDN-H0202' AND `channel` = 'SMS');

-- ---------------------------------------------------------------------
-- 16. Promotional campaigns (US-33a)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `promo_campaigns`
  (`code`, `discount_type`, `discount_value`, `start_date`, `expiry_date`, `usage_limit`, `redemptions`, `min_fare`, `status`, `created_by_staff_id`)
VALUES
('WINTER15', 'percent', 15.00, CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 60 DAY, 500, 42, 0.00,  'Active',     (SELECT id FROM users WHERE email = 'marketing@ecar.co.uk' LIMIT 1)),
('SORRY10',  'percent', 10.00, CURDATE() - INTERVAL 30 DAY, CURDATE() + INTERVAL 90 DAY, 50,  3,  0.00,  'Active',     (SELECT id FROM users WHERE email = 'marketing@ecar.co.uk' LIMIT 1)),
('AIRPORT5', 'fixed',    5.00, CURDATE() - INTERVAL 45 DAY, CURDATE() + INTERVAL 15 DAY, 200, 87, 40.00, 'Paused',     (SELECT id FROM users WHERE email = 'marketing@ecar.co.uk' LIMIT 1)),
('SUMMER20', 'percent', 20.00, CURDATE() - INTERVAL 160 DAY, CURDATE() - INTERVAL 70 DAY, 300, 300, 0.00, 'Limit Reached', (SELECT id FROM users WHERE email = 'marketing@ecar.co.uk' LIMIT 1));

-- ---------------------------------------------------------------------
-- 17. Starter audit trail (US-37)
-- ---------------------------------------------------------------------
INSERT INTO `audit_logs` (`actor_user_id`, `actor_name`, `actor_role`, `action`, `area`, `target_type`, `target_id`, `details`, `created_at`)
SELECT u.`id`, u.`full_name`, u.`staff_role`, a.`action`, a.`area`, a.`ttype`, a.`tid`, a.`details`, NOW() - INTERVAL a.`mins` MINUTE
FROM (
  SELECT 'admin@ecar.co.uk' email, 'Staff account created' action, 'staff' area, 'user' ttype, 'suspended@ecar.co.uk' tid, 'Role: Call Centre' details, 7200 mins UNION ALL
  SELECT 'admin@ecar.co.uk', 'Staff status changed', 'staff', 'user', 'suspended@ecar.co.uk', 'Active -> Suspended (policy breach investigation)', 4300 UNION ALL
  SELECT 'fleet@ecar.co.uk', 'Vehicle status changed', 'fleet', 'car', 'skoda-superb', 'Available -> Maintenance (MOT expired)', 2900 UNION ALL
  SELECT 'support@ecar.co.uk', 'Enquiry assigned', 'enquiries', 'enquiry', 'ENQ-10023', 'Assigned to Priya Shah', 1600 UNION ALL
  SELECT 'support@ecar.co.uk', 'Booking note added', 'bookings', 'booking', 'LDN-H0202', 'Customer called about late pickup', 1560 UNION ALL
  SELECT 'staff@ecar.co.uk', 'Caller verified', 'call_centre', 'user', 'demo@ecar.co.uk', 'Verified by Full Name + Date of Birth', 300 UNION ALL
  SELECT 'staff@ecar.co.uk', 'Booking note added', 'bookings', 'booking', 'PHC-1FEE8', 'Customer asked about a child seat', 120 UNION ALL
  SELECT 'manager@ecar.co.uk', 'VIP tag applied', 'reports', 'user', 'demo@ecar.co.uk', 'Gold tier · 10 completed trips', 60
) a
JOIN `users` u ON u.`email` = a.`email`
WHERE NOT EXISTS (SELECT 1 FROM `audit_logs` WHERE `action` = a.`action` AND `target_id` = a.`tid` AND `actor_user_id` = u.`id`);

UPDATE `users` SET `vip_tag` = 1 WHERE `email` = 'demo@ecar.co.uk';

-- Done.
