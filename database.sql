-- ============================================================
-- EdUCRequest Database Schema
-- Generated from PHP codebase column analysis
-- ============================================================

CREATE DATABASE IF NOT EXISTS `edurequest_db`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_general_ci;

USE `edurequest_db`;

-- ============================================================
-- 1. users
-- Refs: register.php (INSERT), login.php (SELECT *),
--       session.php (id, full_name, email, role, student_id, year_level),
--       dashboard.php (role='Student', id), admin/users.php (SELECT *, DELETE, created_at),
--       login.php (is_active)
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT            NOT NULL AUTO_INCREMENT,
  `student_id` VARCHAR(30)    NOT NULL,
  `full_name`  VARCHAR(150)   NOT NULL,
  `email`      VARCHAR(150)   NOT NULL,
  `course`     VARCHAR(100)   NOT NULL,
  `year_level` TINYINT        NOT NULL DEFAULT 1 COMMENT '1-5',
  `password`   VARCHAR(255)   NOT NULL COMMENT 'password_hash output',
  `role`       ENUM('Student','Admin') NOT NULL DEFAULT 'Student',
  `is_active`  TINYINT(1)     NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email`      (`email`),
  UNIQUE KEY `uq_users_student_id` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 2. document_prices
-- Refs: functions.php (SELECT price WHERE document_type, SELECT * ORDER BY document_type),
--       request-document.php (document_type, price via getAllDocumentTypes)
-- ============================================================
CREATE TABLE IF NOT EXISTS `document_prices` (
  `id`            INT            NOT NULL AUTO_INCREMENT,
  `document_type` VARCHAR(100)   NOT NULL,
  `price`         DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doc_type` (`document_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 3. document_requests
-- Refs: request-document.php (INSERT), my-requests.php (SELECT, UPDATE status/payment_status),
--       dashboard.php (SELECT, COUNT, JOIN users), admin/requests.php (SELECT, UPDATE status/admin_notes, JOIN users)
-- ============================================================
CREATE TABLE IF NOT EXISTS `document_requests` (
  `id`               INT            NOT NULL AUTO_INCREMENT,
  `user_id`          INT            NOT NULL,
  `document_type`    VARCHAR(100)   NOT NULL,
  `quantity`         INT            NOT NULL DEFAULT 1,
  `purpose`          TEXT           NULL,
  `total_amount`     DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
  `payment_method`   VARCHAR(50)    NOT NULL,
  `reference_number` VARCHAR(30)    NOT NULL COMMENT 'UC-YYYYMMDD-NNNN',
  `payment_status`   ENUM('Unpaid','Paid')                                   NOT NULL DEFAULT 'Unpaid',
  `status`           ENUM('Pending','Approved','Processing','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `admin_notes`      TEXT           NULL,
  `request_date`     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ref_number` (`reference_number`),
  KEY `idx_dr_user` (`user_id`),
  CONSTRAINT `fk_dr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 4. payments
-- Refs: request-document.php (INSERT), my-requests.php (UPDATE status, payment_date=NOW()),
--       dashboard.php (SUM(amount) WHERE status='Completed', COUNT WHERE status='Pending')
-- ============================================================
CREATE TABLE IF NOT EXISTS `payments` (
  `id`               INT            NOT NULL AUTO_INCREMENT,
  `request_id`       INT            NOT NULL,
  `user_id`          INT            NOT NULL,
  `amount`           DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
  `payment_method`   VARCHAR(50)    NOT NULL,
  `reference_number` VARCHAR(30)    NOT NULL,
  `status`           ENUM('Pending','Completed') NOT NULL DEFAULT 'Pending',
  `payment_date`     DATETIME       NULL     COMMENT 'Set to NOW() on payment',
  `created_at`       TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pay_request` (`request_id`),
  KEY `idx_pay_user`    (`user_id`),
  CONSTRAINT `fk_pay_request` FOREIGN KEY (`request_id`) REFERENCES `document_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pay_user`    FOREIGN KEY (`user_id`)    REFERENCES `users` (`id`)              ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 5. scholarship_applications
-- Refs: apply-scholarship.php (INSERT), my-applications.php (SELECT, UPDATE status, JOIN users)
-- ============================================================
CREATE TABLE IF NOT EXISTS `scholarship_applications` (
  `id`                  INT            NOT NULL AUTO_INCREMENT,
  `user_id`             INT            NOT NULL,
  `scholarship_type`    VARCHAR(100)   NOT NULL,
  `gwa`                 DECIMAL(5,2)   NOT NULL COMMENT 'General Weighted Average',
  `family_income`       DECIMAL(12,2)  NOT NULL,
  `reason`              TEXT           NOT NULL,
  `required_documents`  TEXT           NULL     COMMENT 'Auto-generated checklist',
  `status`              ENUM('Under Review','Interview','Approved','Rejected') NOT NULL DEFAULT 'Under Review',
  `application_date`    TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sa_user` (`user_id`),
  CONSTRAINT `fk_sa_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 6. notifications
-- Refs: functions.php (SELECT WHERE user_id/is_read, UPDATE is_read),
--       admin/requests.php (INSERT user_id, message, link),
--       notifications.php (message, link, created_at)
-- ============================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id`         INT            NOT NULL AUTO_INCREMENT,
  `user_id`    INT            NOT NULL,
  `message`    TEXT           NOT NULL,
  `link`       VARCHAR(255)   NULL,
  `is_read`    TINYINT(1)     NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Seed: Default admin account (password: admin123)
-- ============================================================
INSERT IGNORE INTO `users` (`student_id`, `full_name`, `email`, `course`, `year_level`, `password`, `role`)
VALUES ('ADMIN-001', 'System Administrator', 'admin@uc.edu.ph', 'N/A', 1,
        '$2y$10$8K1p/a0dL1LXMw0gVz1HFeaRGANGDL1K4FG0fHHRMnGk7HBAMWFKK', 'Admin');
-- ↑ hash of "admin123" — change immediately after first login

-- ============================================================
-- Seed: Default document prices
-- ============================================================
INSERT IGNORE INTO `document_prices` (`document_type`, `price`) VALUES
('Transcript of Records',       150.00),
('Certificate of Enrollment',    50.00),
('Certificate of Good Moral',    50.00),
('Diploma',                     200.00),
('Honorable Dismissal',         100.00),
('Certificate of Grades',        50.00),
('Authentication',              100.00);

-- ============================================================
-- 7. announcements
-- ============================================================
CREATE TABLE IF NOT EXISTS `announcements` (
  `id`         INT            NOT NULL AUTO_INCREMENT,
  `title`      VARCHAR(255)   NOT NULL,
  `content`    TEXT           NOT NULL,
  `created_by` INT            NOT NULL COMMENT 'Admin user id',
  `created_at` TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_ann_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 8. chat_conversations  (one row per student)
-- ============================================================
CREATE TABLE IF NOT EXISTS `chat_conversations` (
  `id`              INT       NOT NULL AUTO_INCREMENT,
  `user_id`         INT       NOT NULL,
  `last_message_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `admin_unread`    INT       NOT NULL DEFAULT 0 COMMENT 'messages admin has not read',
  `student_unread`  INT       NOT NULL DEFAULT 0 COMMENT 'messages student has not read',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_conv_user` (`user_id`),
  CONSTRAINT `fk_conv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 9. chat_messages
-- ============================================================
CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id`              INT       NOT NULL AUTO_INCREMENT,
  `conversation_id` INT       NOT NULL,
  `sender_id`       INT       NOT NULL,
  `sender_role`     ENUM('Student','Admin') NOT NULL,
  `message`         TEXT      NOT NULL,
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_msg_conv` (`conversation_id`),
  CONSTRAINT `fk_msg_conv` FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 10. scholarships (admin-posted scholarship opportunities)
-- ============================================================
CREATE TABLE IF NOT EXISTS `scholarships` (
  `id`           INT       NOT NULL AUTO_INCREMENT,
  `title`        VARCHAR(255) NOT NULL,
  `description`  TEXT      NOT NULL,
  `requirements` TEXT      NOT NULL,
  `benefits`     TEXT      NOT NULL,
  `image_path`   VARCHAR(255) NULL,
  `created_by`   INT       NOT NULL,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_sch_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 11. office_pulse (live office status managed by admin)
-- ============================================================
CREATE TABLE IF NOT EXISTS `office_pulse` (
  `id`                INT           NOT NULL AUTO_INCREMENT,
  `is_online`         TINYINT(1)    NOT NULL DEFAULT 1,
  `department_name`   VARCHAR(255)  NOT NULL DEFAULT 'Registrar & Accounting',
  `is_open`           TINYINT(1)    NOT NULL DEFAULT 1,
  `office_hours`      VARCHAR(100)  NOT NULL DEFAULT '8:00 AM - 5:00 PM (M-F)',
  `queue_count`       INT           NOT NULL DEFAULT 0,
  `queue_capacity`    INT           NOT NULL DEFAULT 50,
  `queue_label`       VARCHAR(100)  NOT NULL DEFAULT 'Medium Traffic',
  `waiting_minutes`   INT           NOT NULL DEFAULT 0,
  `appointment_slots` INT           NOT NULL DEFAULT 0,
  `updated_by`        INT           NULL,
  `updated_at`        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_pulse_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default office pulse row (singleton)
INSERT INTO `office_pulse` (`is_online`,`department_name`,`is_open`,`office_hours`,`queue_count`,`queue_capacity`,`queue_label`,`waiting_minutes`,`appointment_slots`)
VALUES (1,'Registrar & Accounting',1,'8:00 AM - 5:00 PM (M-F)',22,50,'Medium Traffic',18,8)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================================
-- 12. appointment_slots (admin creates available time windows)
-- ============================================================
CREATE TABLE IF NOT EXISTS `appointment_slots` (
  `id`           INT          NOT NULL AUTO_INCREMENT,
  `slot_date`    DATE         NOT NULL,
  `start_time`   TIME         NOT NULL,
  `end_time`     TIME         NOT NULL,
  `max_capacity` INT          NOT NULL DEFAULT 1,
  `booked_count` INT          NOT NULL DEFAULT 0,
  `notes`        VARCHAR(255) NULL,
  `created_by`   INT          NOT NULL,
  `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_slot_date` (`slot_date`),
  CONSTRAINT `fk_slot_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 13. appointment_bookings (student bookings per slot)
-- ============================================================
CREATE TABLE IF NOT EXISTS `appointment_bookings` (
  `id`        INT          NOT NULL AUTO_INCREMENT,
  `slot_id`   INT          NOT NULL,
  `user_id`   INT          NOT NULL,
  `purpose`   VARCHAR(255) NOT NULL,
  `status`    ENUM('Pending','Confirmed','Cancelled','Completed') NOT NULL DEFAULT 'Pending',
  `notes`     TEXT         NULL COMMENT 'Admin notes',
  `booked_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_slot` (`slot_id`, `user_id`),
  KEY `idx_booking_user` (`user_id`),
  CONSTRAINT `fk_booking_slot` FOREIGN KEY (`slot_id`) REFERENCES `appointment_slots` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_booking_user` FOREIGN KEY (`user_id`)  REFERENCES `users` (`id`)             ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 14. queue_tickets (real-time physical queue numbers)
-- ============================================================
CREATE TABLE IF NOT EXISTS `queue_tickets` (
  `id`            INT          NOT NULL AUTO_INCREMENT,
  `queue_number`  INT          NOT NULL,
  `ticket_date`   DATE         NOT NULL,
  `user_id`       INT          NOT NULL,
  `purpose`       VARCHAR(255) NOT NULL,
  `status`        ENUM('Waiting','Serving','Done','Skipped','Cancelled') NOT NULL DEFAULT 'Waiting',
  `called_at`     DATETIME     NULL COMMENT 'When admin called this number',
  `completed_at`  DATETIME     NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_queue_date_number` (`ticket_date`, `queue_number`),
  UNIQUE KEY `uq_user_date` (`user_id`, `ticket_date`) COMMENT 'One ticket per student per day',
  KEY `idx_ticket_date` (`ticket_date`),
  CONSTRAINT `fk_ticket_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
