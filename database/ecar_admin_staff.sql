-- =====================================================================
-- ECAR MVP · Admin & Staff extension (database: ecar_mvp)
-- ---------------------------------------------------------------------
-- Import AFTER database/ecar_mvp.sql (phpMyAdmin > Import, or:
--   mysql -u root ecar_mvp < database/ecar_admin_staff.sql)
--
-- Scope = docs/ECar_MVP_AC_Final.docx (Staff / Admin stories only):
--   US-36  Manage Staff Accounts and Access  -> users.staff_role / account_status,
--                                              staff_roles, role_permissions
--   US-12a Verify and Access Caller Details  -> customer_access_logs (AC3)
--   US-12b Call Centre Manual Booking        -> bookings.channel / created_by_staff_id
--   US-24b Quick Registration (AC6)          -> users.must_change_password
--   Drivers (no login)                       -> drivers.car_id may be empty, unique TFL badge
--
-- Re-runnable: safe to import more than once. It also removes the extra
-- (non-MVP) tables, columns and demo rows added by older versions of this
-- file, so an already-imported database is brought back to the MVP scope.
--
-- Demo staff logins (password for all: Password123@)
--   admin@ecar.co.uk      System Admin   -> Staff Management + Call Centre Desk
--   staff@ecar.co.uk      Call Centre    -> Call Centre Desk
--   manager@ecar.co.uk    Manager     (staff record only, no login)
--   ops@ecar.co.uk        Operations  (staff record only, no login)
--   suspended@ecar.co.uk  Call Centre, Suspended (sign-in is blocked, US-36 AC6)
-- =====================================================================

USE `ecar_mvp`;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Columns needed by the MVP
-- ---------------------------------------------------------------------
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `staff_role` VARCHAR(32) NULL DEFAULT NULL AFTER `role`,
  ADD COLUMN IF NOT EXISTS `account_status` ENUM('Active','Deactivated','Suspended') NOT NULL DEFAULT 'Active' AFTER `staff_role`,
  ADD COLUMN IF NOT EXISTS `must_change_password` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `last_login_at` DATETIME NULL DEFAULT NULL,
  ADD INDEX IF NOT EXISTS `idx_role_staff` (`role`, `staff_role`);

-- Drivers are profiles only (drivers do not sign in). A new driver can be added
-- before a vehicle is allocated, so car_id may be empty (NULL).
ALTER TABLE `drivers`
  MODIFY `car_id` VARCHAR(64) NULL DEFAULT NULL,
  ADD UNIQUE INDEX IF NOT EXISTS `uq_drivers_tfl_badge` (`tfl_badge_no`);

-- A driver without a vehicle cannot take Hire with Driver trips -> Off-duty
UPDATE `drivers` SET `status` = 'Off-duty' WHERE `car_id` IS NULL AND `status` IN ('Available', 'En-route', 'Busy');

ALTER TABLE `bookings`
  ADD COLUMN IF NOT EXISTS `channel` VARCHAR(16) NOT NULL DEFAULT 'ONLINE' AFTER `type`,
  ADD COLUMN IF NOT EXISTS `created_by_staff_id` INT NULL DEFAULT NULL AFTER `channel`;

-- ---------------------------------------------------------------------
-- 2. Staff roles & access (US-36 AC3 / AC4)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `staff_roles` (
  `code` VARCHAR(32) NOT NULL,
  `label` VARCHAR(64) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Staff roles: System Admin, Call Centre, Manager, Operations
-- Only System Admin and Call Centre sign in. Manager / Operations are staff records only
-- (no password, no portal UI). Drivers are driver profiles, not staff accounts.
INSERT INTO `staff_roles` (`code`, `label`, `description`, `sort_order`) VALUES
('admin',       'System Admin', 'Manages staff accounts, roles and account status.',  1),
('call_centre', 'Call Centre',  'Verifies callers and creates phone bookings.',       2),
('manager',     'Manager',      'Staff record only (no portal login).',               3),
('operations',  'Operations',   'Staff record only (no portal login).',               4)
ON DUPLICATE KEY UPDATE `label` = VALUES(`label`), `description` = VALUES(`description`), `sort_order` = VALUES(`sort_order`);

-- Drivers no longer sign in: remove the demo Driver login, deactivate any other Driver login
DELETE FROM `users` WHERE `role` = 'staff' AND `email` = 'driver@ecar.co.uk';
UPDATE `users` SET `account_status` = 'Deactivated' WHERE `role` = 'staff' AND `staff_role` = 'driver';

-- Staff who still hold a role that is no longer in the MVP become Call Centre
UPDATE `users` SET `staff_role` = 'call_centre'
WHERE `role` = 'staff' AND (`staff_role` IS NULL OR `staff_role` = '' OR `staff_role` NOT IN ('admin','call_centre','manager','operations'));
DELETE FROM `staff_roles` WHERE `code` NOT IN ('admin','call_centre','manager','operations');

-- One row = this role may open this function (can_edit 0 = view only)
CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_code` VARCHAR(32) NOT NULL,
  `section` VARCHAR(32) NOT NULL,
  `can_edit` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`role_code`, `section`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Only an Admin manages staff (AC6). Call Centre staff cannot open Administration (AC4).
-- A role with no rows here cannot sign in (Manager / Operations).
DELETE FROM `role_permissions`;
INSERT INTO `role_permissions` (`role_code`, `section`, `can_edit`) VALUES
('admin','dashboard',1),('admin','staff',1),('admin','call_centre',1),('admin','drivers',1),
('call_centre','dashboard',1),('call_centre','call_centre',1);

-- ---------------------------------------------------------------------
-- 3. Caller profile access record (US-12a AC3: staff ID, customer ID, timestamp)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `customer_access_logs` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `staff_id` INT NOT NULL,
  `customer_id` INT NOT NULL,
  `accessed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_access_customer` (`customer_id`, `accessed_at`),
  KEY `idx_access_staff` (`staff_id`, `accessed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Staff accounts (bcrypt of "Password123@")
-- ---------------------------------------------------------------------
SET @demo_hash = '$2y$10$7miSiOXUW4otffbL2rmRBOR3SP6i83MtXhFlnh8d2cMDgrnMpDpHy';

INSERT IGNORE INTO `users`
  (`full_name`, `email`, `phone`, `address`, `dob`, `role`, `staff_role`, `account_status`, `password_hash`, `is_active`)
VALUES
('Amelia Hart',      'admin@ecar.co.uk',     '020 7946 0901',   'ECAR HQ, Canary Wharf, London',          '1987-03-12', 'staff', 'admin',       'Active',    @demo_hash, 1),
('George Smith',     'manager@ecar.co.uk',   '020 7946 0902',   'ECAR HQ, Canary Wharf, London',          '1979-06-30', 'staff', 'manager',     'Active',    @demo_hash, 1),
('Grace Owens',      'ops@ecar.co.uk',       '020 7946 0905',   'ECAR Control Centre, Canary Wharf',      '1991-09-14', 'staff', 'operations',  'Active',    @demo_hash, 1),
('Tom Riley',        'suspended@ecar.co.uk', '020 7946 0909',   'ECAR Call Centre, Canary Wharf, London', '1993-07-25', 'staff', 'call_centre', 'Suspended', @demo_hash, 1);

-- Manager / Operations have no login: remove their password
UPDATE `users` SET `password_hash` = '', `must_change_password` = 0
WHERE `role` = 'staff' AND `staff_role` IN ('manager', 'operations');

-- The existing staff account from ecar_mvp.sql is a Call Centre agent
UPDATE `users` SET `staff_role` = 'call_centre'
WHERE `email` = 'staff@ecar.co.uk' AND `role` = 'staff' AND (`staff_role` IS NULL OR `staff_role` = '');

-- ---------------------------------------------------------------------
-- 5. Clean-up of older (non-MVP) versions of this file
-- ---------------------------------------------------------------------
-- Demo staff whose roles were removed from the MVP
DELETE FROM `users` WHERE `role` = 'staff'
  AND `email` IN ('support@ecar.co.uk', 'fleet@ecar.co.uk', 'vehicles@ecar.co.uk', 'marketing@ecar.co.uk');

-- Demo historic bookings (refs PHC-H0101 / LDN-H0202 ...) and demo customers
DELETE FROM `bookings` WHERE `ref` REGEXP '^(PHC|LDN)-H[0-9]{4}$';
DELETE FROM `users` WHERE `role` = 'customer'
  AND `email` IN ('james.walker@example.com', 'emma.taylor@example.com', 'noah.patel@example.com', 'lily.evans@example.com');

-- A car taken off the road by the old MOT demo goes back to Available
UPDATE `cars` SET `status` = 'Available' WHERE `id` = 'skoda-superb' AND `status` = 'Maintenance';

-- Tables outside the MVP scope (audit, enquiries, reviews, promotions, holds, notes)
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `enquiry_messages`;
DROP TABLE IF EXISTS `enquiries`;
DROP TABLE IF EXISTS `booking_notes`;
DROP TABLE IF EXISTS `communications`;
DROP TABLE IF EXISTS `vehicle_holds`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `promo_redemptions`;
DROP TABLE IF EXISTS `promo_campaigns`;

-- Columns outside the MVP scope
ALTER TABLE `users`
  DROP COLUMN IF EXISTS `vip_tag`,
  DROP COLUMN IF EXISTS `marketing_opt_in`;
ALTER TABLE `cars`
  DROP COLUMN IF EXISTS `make`,
  DROP COLUMN IF EXISTS `model`,
  DROP COLUMN IF EXISTS `mot_expiry`,
  DROP COLUMN IF EXISTS `updated_at`;
ALTER TABLE `drivers`
  DROP FOREIGN KEY IF EXISTS `fk_drivers_user`;
ALTER TABLE `drivers`
  DROP INDEX IF EXISTS `uq_drivers_user`,
  DROP INDEX IF EXISTS `uq_driver_licence`;
ALTER TABLE `drivers`
  DROP COLUMN IF EXISTS `user_id`,
  DROP COLUMN IF EXISTS `licence_number`,
  DROP COLUMN IF EXISTS `shift_days`,
  DROP COLUMN IF EXISTS `shift_hours`,
  DROP COLUMN IF EXISTS `updated_at`;
ALTER TABLE `bookings`
  DROP INDEX IF EXISTS `idx_channel_status`;
ALTER TABLE `bookings`
  DROP COLUMN IF EXISTS `completed_at`,
  DROP COLUMN IF EXISTS `cancel_reason`;

-- ---------------------------------------------------------------------
-- 6. Relationships (foreign keys) between tables
-- ---------------------------------------------------------------------
--   bookings.user_id             -> users.id        (customer who owns the booking)
--   bookings.car_id              -> cars.id         (booked vehicle)
--   bookings.created_by_staff_id -> users.id        (Call Centre agent, US-12b)
--   users.staff_role             -> staff_roles.code
--   role_permissions.role_code   -> staff_roles.code
--   customer_access_logs.staff_id / customer_id -> users.id (US-12a AC3)
--   (drivers.car_id -> cars.id already exists in ecar_mvp.sql)

-- Remove rows that would break a relationship before adding the keys
UPDATE `bookings` SET `created_by_staff_id` = NULL
WHERE `created_by_staff_id` IS NOT NULL AND `created_by_staff_id` NOT IN (SELECT `id` FROM `users`);
UPDATE `users` SET `staff_role` = NULL WHERE `role` <> 'staff' AND `staff_role` IS NOT NULL;
DELETE FROM `customer_access_logs`
WHERE `staff_id` NOT IN (SELECT `id` FROM `users`) OR `customer_id` NOT IN (SELECT `id` FROM `users`);
DELETE FROM `bookings` WHERE `user_id` NOT IN (SELECT `id` FROM `users`) OR `car_id` NOT IN (SELECT `id` FROM `cars`);

ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_user` FOREIGN KEY IF NOT EXISTS (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bookings_car` FOREIGN KEY IF NOT EXISTS (`car_id`) REFERENCES `cars` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_bookings_staff` FOREIGN KEY IF NOT EXISTS (`created_by_staff_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL;

ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_staff_role` FOREIGN KEY IF NOT EXISTS (`staff_role`) REFERENCES `staff_roles` (`code`) ON UPDATE CASCADE ON DELETE SET NULL;

ALTER TABLE `role_permissions`
  ADD CONSTRAINT `fk_permissions_role` FOREIGN KEY IF NOT EXISTS (`role_code`) REFERENCES `staff_roles` (`code`) ON UPDATE CASCADE ON DELETE CASCADE;

ALTER TABLE `customer_access_logs`
  ADD CONSTRAINT `fk_access_staff` FOREIGN KEY IF NOT EXISTS (`staff_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  ADD CONSTRAINT `fk_access_customer` FOREIGN KEY IF NOT EXISTS (`customer_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE CASCADE;

-- Done.
