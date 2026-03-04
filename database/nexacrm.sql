-- ============================================================
--  NEXACRM Multi-Tenant Database Setup
-- ============================================================

CREATE DATABASE IF NOT EXISTS `nexacrm` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `nexacrm`;

CREATE TABLE IF NOT EXISTS `companies` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(30) NOT NULL DEFAULT '',
    `plan` ENUM('starter','pro','enterprise') NOT NULL DEFAULT 'starter',
    `billing_cycle` ENUM('monthly','halfyearly','yearly') NOT NULL DEFAULT 'monthly',
    `price_paid` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    `subscription_start` DATE DEFAULT NULL,
    `subscription_end` DATE DEFAULT NULL,
    `status` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `plan_prices` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `plan` ENUM('starter','pro','enterprise') NOT NULL,
    `billing_cycle` ENUM('monthly','halfyearly','yearly') NOT NULL,
    `price` DECIMAL(8,2) NOT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `plan_cycle` (`plan`,`billing_cycle`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `payments` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `company_id` INT(11) NOT NULL,
    `amount` DECIMAL(8,2) NOT NULL,
    `plan` ENUM('starter','pro','enterprise') NOT NULL,
    `billing_cycle` ENUM('monthly','halfyearly','yearly') NOT NULL,
    `card_last4` CHAR(4) NOT NULL DEFAULT '',
    `card_holder` VARCHAR(255) NOT NULL DEFAULT '',
    `status` ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
    `paid_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `mail_log` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `company_id` INT(11) NOT NULL,
    `sender_id` INT(11) NOT NULL,
    `contact_id` INT(11) DEFAULT NULL,
    `to_email` VARCHAR(255) NOT NULL,
    `to_name` VARCHAR(255) NOT NULL DEFAULT '',
    `subject` VARCHAR(500) NOT NULL,
    `body_preview` TEXT,
    `sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `admin_users` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `crm_users` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `company_id` INT(11) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('manager','sales') NOT NULL DEFAULT 'sales',
    `status` TINYINT(1) NOT NULL DEFAULT 1,
    `smtp_host` VARCHAR(255) DEFAULT NULL,
    `smtp_port` SMALLINT DEFAULT NULL,
    `smtp_secure` ENUM('tls','ssl') DEFAULT NULL,
    `smtp_user` VARCHAR(255) DEFAULT NULL,
    `smtp_pass_enc` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  crm_leads — PIPELINE STAGE 1
-- ============================================================
CREATE TABLE IF NOT EXISTS `crm_leads` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `company_id` INT(11) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(100) NOT NULL DEFAULT '',
    `phone` VARCHAR(30) NOT NULL DEFAULT '',
    `company` VARCHAR(255) NOT NULL DEFAULT '',
    `source` ENUM('Website','Referral','Cold Call','Social Media','Email Campaign','Other') NOT NULL DEFAULT 'Other',
    `stage` ENUM('New','Contacted','Qualified','Lost') NOT NULL DEFAULT 'New',
    `notes` TEXT,
    `assigned_to` INT(11) NOT NULL DEFAULT 0,
    `created_by` INT(11) NOT NULL DEFAULT 0,
    `is_converted` TINYINT(1) NOT NULL DEFAULT 0,
    `converted_contact_id` INT(11) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  crm_contact — PIPELINE STAGE 2
-- ============================================================
CREATE TABLE IF NOT EXISTS `crm_contact` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `company_id` INT(11) NOT NULL,
    `first_name` VARCHAR(255) NOT NULL,
    `last_name` VARCHAR(255) NOT NULL DEFAULT '',
    `email` VARCHAR(100) NOT NULL DEFAULT '',
    `phone` VARCHAR(30) NOT NULL DEFAULT '',
    `company` VARCHAR(255) NOT NULL DEFAULT '',
    `industry` VARCHAR(255) NOT NULL DEFAULT '',
    `budget` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('Contact','Proposal','Customer','Archive') NOT NULL DEFAULT 'Contact',
    `assigned_to` INT(11) NOT NULL DEFAULT 0,
    `created_by` INT(11) NOT NULL DEFAULT 0,
    `converted_from_lead_id` INT(11) DEFAULT NULL,
    `notes` TEXT,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  crm_opportunity — PIPELINE STAGE 3
-- ============================================================
CREATE TABLE IF NOT EXISTS `crm_opportunity` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `company_id` INT(11) NOT NULL,
    `contact_id` INT(11) NOT NULL DEFAULT 0,
    `title` VARCHAR(255) NOT NULL,
    `value` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `stage` ENUM('Proposal','Negotiation','Won','Lost') NOT NULL DEFAULT 'Proposal',
    `close_date` DATE DEFAULT NULL,
    `assigned_to` INT(11) NOT NULL DEFAULT 0,
    `created_by` INT(11) NOT NULL DEFAULT 0,
    `notes` TEXT,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `crm_tasks` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `company_id` INT(11) NOT NULL,
    `description` TEXT NOT NULL,
    `due_date` DATE DEFAULT NULL,
    `status` ENUM('Pending','Completed') NOT NULL DEFAULT 'Pending',
    `contact_id` INT(11) NOT NULL DEFAULT 0,
    `sales_rep` INT(11) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  DEMO DATA
-- ============================================================
INSERT INTO `admin_users` (`name`, `email`, `password`) VALUES
('Super Admin', 'admin@nexacrm.com', '0192023a7bbd73250516f069df18b500');

INSERT INTO `plan_prices` (`plan`,`billing_cycle`,`price`) VALUES
('starter','monthly',1499.00),
('starter','halfyearly',7999.00),
('starter','yearly',14999.00),
('pro','monthly',3999.00),
('pro','halfyearly',21999.00),
('pro','yearly',39999.00),
('enterprise','monthly',7999.00),
('enterprise','halfyearly',43999.00),
('enterprise','yearly',79999.00);

INSERT INTO `companies` (`id`,`name`,`email`,`phone`,`plan`,`billing_cycle`,`price_paid`,`subscription_start`,`subscription_end`,`status`) VALUES
(1,'TechCorp Solutions','contact@techcorp.com','9800001111','pro','monthly',3999.00,'2026-03-01','2026-04-01',1),
(2,'RetailPlus Ltd','hello@retailplus.com','9800002222','starter','yearly',14999.00,'2026-01-01','2027-01-01',1);

INSERT INTO `crm_users` (`id`,`company_id`,`name`,`email`,`password`,`role`,`status`) VALUES
(1,1,'Alex Manager','manager@techcorp.com','202cb962ac59075b964b07152d234b70','manager',1),
(2,1,'Mark Davis','mark@techcorp.com','202cb962ac59075b964b07152d234b70','sales',1),
(3,1,'Sarah Johnson','sarah@techcorp.com','202cb962ac59075b964b07152d234b70','sales',1),
(4,2,'Bob Manager','manager@retailplus.com','202cb962ac59075b964b07152d234b70','manager',1),
(5,2,'Lisa Ray','lisa@retailplus.com','202cb962ac59075b964b07152d234b70','sales',1);

INSERT INTO `crm_leads` (`id`,`company_id`,`name`,`email`,`phone`,`company`,`source`,`stage`,`notes`,`assigned_to`,`created_by`,`is_converted`,`converted_contact_id`) VALUES
(1,1,'David Smith','david@abc.com','9876543210','ABC Corp','Referral','Contacted','Reached out via LinkedIn. Interested in enterprise plan.',2,2,0,NULL),
(2,1,'George Wood','george@xyz.com','9876543211','XYZ Ltd','Cold Call','Qualified','Budget confirmed. Ready for proposal.',2,2,0,NULL),
(3,1,'Emma Brown','emma@delta.com','9876543212','Delta Inc','Website','Qualified','Came through contact form. High-value buyer.',3,3,1,1),
(4,2,'James Miller','james@sigma.com','9876543213','Sigma Co','Website','New','Came through website form.',5,5,0,NULL);

INSERT INTO `crm_contact` (`id`,`company_id`,`first_name`,`last_name`,`email`,`phone`,`company`,`industry`,`budget`,`status`,`assigned_to`,`created_by`,`converted_from_lead_id`,`notes`) VALUES
(1,1,'Emma','Brown','emma@delta.com','9876543212','Delta Inc','Healthcare',40000.00,'Customer',3,1,3,'Converted from lead. High-value account.'),
(2,1,'Olivia','Taylor','olivia@apex.com','9876543215','Apex Tech','Technology',55000.00,'Contact',2,1,NULL,'Direct contact. Enterprise prospect.'),
(3,2,'Olivia','Davis','olivia@omega.com','9876543214','Omega Tech','IT Services',60000.00,'Contact',5,4,NULL,'Key enterprise account.');

INSERT INTO `crm_opportunity` (`company_id`,`contact_id`,`title`,`value`,`stage`,`close_date`,`assigned_to`,`created_by`,`notes`) VALUES
(1,1,'Delta Inc Enterprise Licence',40000.00,'Won','2026-02-20',3,1,'Closed. Full payment received.'),
(1,2,'Apex Tech Annual SaaS Subscription',55000.00,'Proposal','2026-03-30',2,1,'Proposal sent, awaiting board approval.'),
(2,3,'Omega Tech Consulting Package',60000.00,'Negotiation','2026-04-01',5,4,'Negotiating payment terms.');

INSERT INTO `crm_tasks` (`company_id`,`description`,`due_date`,`status`,`contact_id`,`sales_rep`) VALUES
(1,'Follow up call with Olivia Taylor','2026-03-10','Pending',2,2),
(1,'Send revised proposal to Olivia','2026-03-15','Pending',2,2),
(1,'Delta Inc onboarding kickoff','2026-02-25','Completed',1,3),
(2,'Schedule demo for Omega Tech','2026-03-20','Pending',3,5),
(2,'Negotiate final contract terms','2026-04-01','Pending',3,5);

INSERT INTO `payments` (`company_id`,`amount`,`plan`,`billing_cycle`,`card_last4`,`card_holder`,`status`,`paid_at`) VALUES
(1,3999.00,'pro','monthly','4242','Alex Manager','paid','2026-03-01 10:00:00'),
(2,14999.00,'starter','yearly','1234','Bob Manager','paid','2026-01-01 09:30:00');
