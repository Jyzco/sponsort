-- ============================================================================
-- SPONSORT — Physical Database Schema & Initial Seed Data (MariaDB 10.4+ / MySQL)
-- Platform: Sponsorship Discovery & Networking Platform (Pure PHP + MySQLi)
-- Implements 24 base relations, 6 SQL views, secondary indexes, CHECK constraints,
-- composite subtype FKs, notification XOR arc, and partial-unique open interest.
-- ============================================================================

DROP DATABASE IF EXISTS `sponsort_db`;
CREATE DATABASE `sponsort_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `sponsort_db`;

SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- ============================================================================
-- 1. LOOKUP RELATIONS (7 tables)
-- ============================================================================

CREATE TABLE `industry` (
  `industry_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(255)    NOT NULL,
  `is_active`   TINYINT(1)      NOT NULL DEFAULT 1,
  PRIMARY KEY (`industry_id`),
  UNIQUE KEY `uk_industry_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `organization_type` (
  `organization_type_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`                 VARCHAR(255)    NOT NULL,
  `is_active`            TINYINT(1)      NOT NULL DEFAULT 1,
  PRIMARY KEY (`organization_type_id`),
  UNIQUE KEY `uk_org_type_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sponsorship_interest` (
  `interest_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(255)    NOT NULL,
  `is_active`   TINYINT(1)      NOT NULL DEFAULT 1,
  PRIMARY KEY (`interest_id`),
  UNIQUE KEY `uk_interest_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sponsorship_objective` (
  `objective_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(255)    NOT NULL,
  `is_active`    TINYINT(1)      NOT NULL DEFAULT 1,
  PRIMARY KEY (`objective_id`),
  UNIQUE KEY `uk_objective_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `event_category` (
  `category_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(255)    NOT NULL,
  `is_active`   TINYINT(1)      NOT NULL DEFAULT 1,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uk_category_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `target_audience` (
  `audience_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(255)    NOT NULL,
  `is_active`   TINYINT(1)      NOT NULL DEFAULT 1,
  PRIMARY KEY (`audience_id`),
  UNIQUE KEY `uk_audience_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `response_reason` (
  `reason_id`     BIGINT UNSIGNED          NOT NULL AUTO_INCREMENT,
  `reason_type`   ENUM('ACCEPT','REJECT')  NOT NULL,
  `label`         VARCHAR(255)             NOT NULL,
  `requires_note` TINYINT(1)               NOT NULL DEFAULT 0,
  `is_active`     TINYINT(1)               NOT NULL DEFAULT 1,
  PRIMARY KEY (`reason_id`),
  UNIQUE KEY `uk_reason_type_label` (`reason_type`, `label`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. ACCOUNT & PROFILE SUPER/SUBTYPE RELATIONS (3 tables)
-- ============================================================================

CREATE TABLE `user_account` (
  `user_id`             BIGINT UNSIGNED                    NOT NULL AUTO_INCREMENT,
  `email`               VARCHAR(254)                       NOT NULL,
  `password_hash`       VARCHAR(255)                       NOT NULL,
  `role`                VARCHAR(10)                        NOT NULL,
  `is_active`           TINYINT(1)                         NOT NULL DEFAULT 1,
  `verification_status` ENUM('PENDING','VERIFIED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `verified_by_admin_id` BIGINT UNSIGNED                   NULL,
  `verified_at`         DATETIME                           NULL,
  `rejection_reason`    VARCHAR(500)                       NULL,
  `display_name`        VARCHAR(150)                       NULL,
  `created_at`          DATETIME                           NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `ux_user_email` (`email`),
  UNIQUE KEY `uk_user_id_role` (`user_id`, `role`),
  CONSTRAINT `ck_user_role` CHECK (`role` IN ('COMPANY','EO','ADMIN')),
  CONSTRAINT `ck_user_email_at` CHECK (`email` LIKE '%@%'),
  CONSTRAINT `fk_user_verified_by` FOREIGN KEY (`verified_by_admin_id`)
    REFERENCES `user_account` (`user_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `event_organizer` (
  `user_id`              BIGINT UNSIGNED NOT NULL,
  `role`                 VARCHAR(10)     NOT NULL DEFAULT 'EO',
  `name`                 VARCHAR(150)    NOT NULL,
  `organization_type_id` BIGINT UNSIGNED NOT NULL,
  `description`          VARCHAR(2000)   NOT NULL,
  `location`             VARCHAR(100)    NOT NULL,
  `logo_ref`             VARCHAR(500)    NULL,
  `website`              VARCHAR(500)    NULL,
  `social_media`         VARCHAR(500)    NULL,
  `pic_name`             VARCHAR(150)    NULL,
  `pic_contact`          VARCHAR(150)    NULL,
  `show_contact`         TINYINT(1)      NOT NULL DEFAULT 0,
  `avatar_color`         VARCHAR(20)     NOT NULL DEFAULT 'blue',
  PRIMARY KEY (`user_id`),
  CONSTRAINT `ck_eo_role` CHECK (`role` = 'EO'),
  CONSTRAINT `fk_eo_user_role` FOREIGN KEY (`user_id`, `role`)
    REFERENCES `user_account` (`user_id`, `role`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_eo_org_type` FOREIGN KEY (`organization_type_id`)
    REFERENCES `organization_type` (`organization_type_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `company` (
  `user_id`      BIGINT UNSIGNED NOT NULL,
  `role`         VARCHAR(10)     NOT NULL DEFAULT 'COMPANY',
  `name`         VARCHAR(150)    NOT NULL,
  `industry_id`  BIGINT UNSIGNED NOT NULL,
  `description`  VARCHAR(2000)   NOT NULL,
  `location`     VARCHAR(100)    NOT NULL,
  `logo_ref`     VARCHAR(500)    NULL,
  `website`      VARCHAR(500)    NULL,
  `social_media` VARCHAR(500)    NULL,
  `pic_name`     VARCHAR(150)    NULL,
  `pic_contact`  VARCHAR(150)    NULL,
  `show_contact` TINYINT(1)      NOT NULL DEFAULT 0,
  `avatar_color` VARCHAR(20)     NOT NULL DEFAULT 'green',
  PRIMARY KEY (`user_id`),
  KEY `ix_company_industry_location` (`industry_id`, `location`),
  CONSTRAINT `ck_company_role` CHECK (`role` = 'COMPANY'),
  CONSTRAINT `fk_company_user_role` FOREIGN KEY (`user_id`, `role`)
    REFERENCES `user_account` (`user_id`, `role`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_company_industry` FOREIGN KEY (`industry_id`)
    REFERENCES `industry` (`industry_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. PREFERENCE JUNCTION RELATIONS (4 tables)
-- ============================================================================

CREATE TABLE `company_interest` (
  `company_id`  BIGINT UNSIGNED NOT NULL,
  `interest_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`company_id`, `interest_id`),
  KEY `ix_ci_interest` (`interest_id`, `company_id`),
  CONSTRAINT `fk_ci_company` FOREIGN KEY (`company_id`)
    REFERENCES `company` (`user_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ci_interest` FOREIGN KEY (`interest_id`)
    REFERENCES `sponsorship_interest` (`interest_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `company_objective` (
  `company_id`   BIGINT UNSIGNED NOT NULL,
  `objective_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`company_id`, `objective_id`),
  KEY `ix_co_objective` (`objective_id`, `company_id`),
  CONSTRAINT `fk_co_company` FOREIGN KEY (`company_id`)
    REFERENCES `company` (`user_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_co_objective` FOREIGN KEY (`objective_id`)
    REFERENCES `sponsorship_objective` (`objective_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `eo_event_category` (
  `eo_id`       BIGINT UNSIGNED NOT NULL,
  `category_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`eo_id`, `category_id`),
  CONSTRAINT `fk_eec_eo` FOREIGN KEY (`eo_id`)
    REFERENCES `event_organizer` (`user_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_eec_cat` FOREIGN KEY (`category_id`)
    REFERENCES `event_category` (`category_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `eo_target_audience` (
  `eo_id`       BIGINT UNSIGNED NOT NULL,
  `audience_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`eo_id`, `audience_id`),
  CONSTRAINT `fk_eta_eo` FOREIGN KEY (`eo_id`)
    REFERENCES `event_organizer` (`user_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_eta_aud` FOREIGN KEY (`audience_id`)
    REFERENCES `target_audience` (`audience_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. EVENT RELATIONS (3 tables)
-- ============================================================================

CREATE TABLE `event` (
  `event_id`            BIGINT UNSIGNED                   NOT NULL AUTO_INCREMENT,
  `eo_id`               BIGINT UNSIGNED                   NOT NULL,
  `name`                VARCHAR(150)                      NOT NULL,
  `start_date`          DATE                              NOT NULL,
  `end_date`            DATE                              NOT NULL,
  `location`            VARCHAR(100)                      NOT NULL,
  `description`         VARCHAR(2000)                     NOT NULL,
  `sponsorship_mode`    ENUM('SINGLE','AGGREGATE')        NOT NULL DEFAULT 'AGGREGATE',
  `funding_target`      BIGINT UNSIGNED                   NOT NULL DEFAULT 0,
  `estimated_attendees` INT UNSIGNED                      NOT NULL DEFAULT 0,
  `sponsorship_type`    VARCHAR(255)                      NULL,
  `benefits`            VARCHAR(2000)                     NULL,
  `requirements`        VARCHAR(2000)                     NULL,
  `event_criteria`      VARCHAR(2000)                     NULL,
  `sdg_goal`            VARCHAR(100)                      NOT NULL DEFAULT 'SDG 8: Decent Work & Economic Growth',
  `event_status`        ENUM('DRAFT','PUBLISHED','CLOSED') NOT NULL DEFAULT 'PUBLISHED',
  `pic_name`            VARCHAR(150)                      NULL,
  `pic_contact`         VARCHAR(150)                      NULL,
  `show_contact`        TINYINT(1)                        NOT NULL DEFAULT 0,
  `created_at`          DATETIME                          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`event_id`),
  KEY `ix_event_location_start` (`location`, `start_date`),
  KEY `ix_event_eo` (`eo_id`),
  CONSTRAINT `ck_event_dates` CHECK (`end_date` >= `start_date`),
  CONSTRAINT `fk_event_eo` FOREIGN KEY (`eo_id`)
    REFERENCES `event_organizer` (`user_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `event_event_category` (
  `event_id`    BIGINT UNSIGNED NOT NULL,
  `category_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`event_id`, `category_id`),
  KEY `ix_eec_category` (`category_id`, `event_id`),
  CONSTRAINT `fk_evcat_event` FOREIGN KEY (`event_id`)
    REFERENCES `event` (`event_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_evcat_cat` FOREIGN KEY (`category_id`)
    REFERENCES `event_category` (`category_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `event_target_audience` (
  `event_id`    BIGINT UNSIGNED NOT NULL,
  `audience_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`event_id`, `audience_id`),
  KEY `ix_eta_audience` (`audience_id`, `event_id`),
  CONSTRAINT `fk_evaud_event` FOREIGN KEY (`event_id`)
    REFERENCES `event` (`event_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_evaud_aud` FOREIGN KEY (`audience_id`)
    REFERENCES `target_audience` (`audience_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. INTERACTION RELATIONS (7 tables)
-- ============================================================================

CREATE TABLE `saved_event` (
  `company_id` BIGINT UNSIGNED NOT NULL,
  `event_id`   BIGINT UNSIGNED NOT NULL,
  `saved_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`company_id`, `event_id`),
  CONSTRAINT `fk_se_company` FOREIGN KEY (`company_id`)
    REFERENCES `company` (`user_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_se_event` FOREIGN KEY (`event_id`)
    REFERENCES `event` (`event_id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `saved_company` (
  `eo_id`      BIGINT UNSIGNED NOT NULL,
  `company_id` BIGINT UNSIGNED NOT NULL,
  `saved_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`eo_id`, `company_id`),
  CONSTRAINT `fk_sc_eo` FOREIGN KEY (`eo_id`)
    REFERENCES `event_organizer` (`user_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_sc_company` FOREIGN KEY (`company_id`)
    REFERENCES `company` (`user_id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `proposal` (
  `proposal_id`        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_id`           BIGINT UNSIGNED NOT NULL,
  `company_id`         BIGINT UNSIGNED NOT NULL,
  `requested_amount`   BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `proposal_message`   VARCHAR(2000)   NULL,
  `status`             ENUM('NEW','IN_REVIEW','ACCEPTED','REJECTED') NOT NULL DEFAULT 'NEW',
  `document_ref`       VARCHAR(500)    NOT NULL,
  `document_name`      VARCHAR(255)    NOT NULL,
  `sent_at`            DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `opened_at`          DATETIME        NULL,
  `responded_at`       DATETIME        NULL,
  `response_reason_id` BIGINT UNSIGNED NULL,
  `response_note`      VARCHAR(2000)   NULL,
  PRIMARY KEY (`proposal_id`),
  KEY `ix_proposal_company_status` (`company_id`, `status`),
  KEY `ix_proposal_event` (`event_id`),
  KEY `ix_proposal_inreview` (`status`, `opened_at`),
  CONSTRAINT `ck_proposal_lifecycle` CHECK (
    (`status` = 'NEW' AND `opened_at` IS NULL AND `responded_at` IS NULL)
    OR (`status` = 'IN_REVIEW' AND `opened_at` IS NOT NULL AND `responded_at` IS NULL)
    OR (`status` IN ('ACCEPTED','REJECTED') AND `opened_at` IS NOT NULL AND `responded_at` IS NOT NULL)
  ),
  CONSTRAINT `ck_proposal_reject_reason` CHECK (
    `status` <> 'REJECTED' OR `response_reason_id` IS NOT NULL
  ),
  CONSTRAINT `fk_prop_event` FOREIGN KEY (`event_id`)
    REFERENCES `event` (`event_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_prop_company` FOREIGN KEY (`company_id`)
    REFERENCES `company` (`user_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_prop_reason` FOREIGN KEY (`response_reason_id`)
    REFERENCES `response_reason` (`reason_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `conversation` (
  `conversation_id`   BIGINT UNSIGNED            NOT NULL AUTO_INCREMENT,
  `event_id`          BIGINT UNSIGNED            NOT NULL,
  `company_id`        BIGINT UNSIGNED            NOT NULL,
  `source`            ENUM('INTEREST','PROPOSAL') NOT NULL,
  `proposal_id`       BIGINT UNSIGNED            NULL,
  `state`             ENUM('OPEN','CLOSED')      NOT NULL DEFAULT 'OPEN',
  `open_interest_key` VARCHAR(64) AS (
    IF(`source` = 'INTEREST' AND `state` = 'OPEN', CONCAT(`event_id`, ':', `company_id`), NULL)
  ) PERSISTENT,
  `created_at`        DATETIME                   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `closed_at`         DATETIME                   NULL,
  PRIMARY KEY (`conversation_id`),
  UNIQUE KEY `uk_conv_proposal` (`proposal_id`),
  UNIQUE KEY `ux_conv_open_interest` (`open_interest_key`),
  KEY `ix_conv_company` (`company_id`, `state`),
  KEY `ix_conv_event` (`event_id`, `state`),
  CONSTRAINT `ck_conv_source` CHECK ((`source` = 'PROPOSAL') = (`proposal_id` IS NOT NULL)),
  CONSTRAINT `ck_conv_closed` CHECK ((`state` = 'CLOSED') = (`closed_at` IS NOT NULL)),
  CONSTRAINT `fk_conv_event` FOREIGN KEY (`event_id`)
    REFERENCES `event` (`event_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_conv_company` FOREIGN KEY (`company_id`)
    REFERENCES `company` (`user_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_conv_proposal` FOREIGN KEY (`proposal_id`)
    REFERENCES `proposal` (`proposal_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `message` (
  `message_id`      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` BIGINT UNSIGNED NOT NULL,
  `sender_id`       BIGINT UNSIGNED NOT NULL,
  `body`            TEXT            NOT NULL,
  `sent_at`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`message_id`),
  KEY `ix_msg_conv_time` (`conversation_id`, `sent_at`),
  CONSTRAINT `fk_msg_conv` FOREIGN KEY (`conversation_id`)
    REFERENCES `conversation` (`conversation_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`)
    REFERENCES `user_account` (`user_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `partner_display_approval` (
  `proposal_id`  BIGINT UNSIGNED                        NOT NULL,
  `status`       ENUM('PENDING','APPROVED','DECLINED')  NOT NULL DEFAULT 'PENDING',
  `requested_at` DATETIME                               NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `decided_at`   DATETIME                               NULL,
  PRIMARY KEY (`proposal_id`),
  CONSTRAINT `fk_pda_proposal` FOREIGN KEY (`proposal_id`)
    REFERENCES `proposal` (`proposal_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notification` (
  `notification_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipient_id`    BIGINT UNSIGNED NOT NULL,
  `type`            ENUM('INTEREST_RECEIVED','PROPOSAL_RECEIVED','PROPOSAL_RESPONDED','PARTNER_APPROVAL_REQUEST') NOT NULL,
  `conversation_id` BIGINT UNSIGNED NULL,
  `proposal_id`     BIGINT UNSIGNED NULL,
  `message_text`    VARCHAR(500)    NULL,
  `is_read`         TINYINT(1)      NOT NULL DEFAULT 0,
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  KEY `ix_notif_unread` (`recipient_id`, `is_read`, `created_at`),
  CONSTRAINT `ck_notification_arc` CHECK (
    (`conversation_id` IS NOT NULL AND `proposal_id` IS NULL)
    OR (`conversation_id` IS NULL AND `proposal_id` IS NOT NULL)
  ),
  CONSTRAINT `fk_notif_recipient` FOREIGN KEY (`recipient_id`)
    REFERENCES `user_account` (`user_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_notif_conv` FOREIGN KEY (`conversation_id`)
    REFERENCES `conversation` (`conversation_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_notif_prop` FOREIGN KEY (`proposal_id`)
    REFERENCES `proposal` (`proposal_id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. SQL VIEWS (6 views from Physical Design §5.5)
-- ============================================================================

CREATE OR REPLACE VIEW `v_event_discovery` AS
SELECT
  e.event_id,
  e.eo_id,
  e.name,
  e.start_date,
  e.end_date,
  e.location,
  e.description,
  e.sponsorship_mode,
  e.funding_target,
  e.estimated_attendees,
  e.sponsorship_type,
  e.benefits,
  e.requirements,
  e.event_criteria,
  e.sdg_goal,
  e.event_status,
  CASE WHEN e.show_contact = 1 THEN e.pic_name ELSE NULL END AS pic_name,
  CASE WHEN e.show_contact = 1 THEN e.pic_contact ELSE NULL END AS pic_contact,
  e.show_contact,
  e.created_at,
  eo.name AS eo_name,
  ot.name AS organization_type,
  eo.location AS eo_location,
  eo.avatar_color AS eo_avatar_color,
  eo.logo_ref AS eo_logo_ref,
  u.verification_status AS eo_verification_status
FROM `event` e
JOIN `event_organizer` eo ON eo.user_id = e.eo_id
JOIN `organization_type` ot ON ot.organization_type_id = eo.organization_type_id
JOIN `user_account` u ON u.user_id = eo.user_id AND u.is_active = 1;

CREATE OR REPLACE VIEW `v_company_discovery` AS
SELECT
  c.user_id AS company_id,
  c.name,
  i.industry_id,
  i.name AS industry,
  c.description,
  c.location,
  c.logo_ref,
  c.website,
  c.social_media,
  CASE WHEN c.show_contact = 1 THEN c.pic_name ELSE NULL END AS pic_name,
  CASE WHEN c.show_contact = 1 THEN c.pic_contact ELSE NULL END AS pic_contact,
  c.show_contact,
  c.avatar_color,
  u.verification_status
FROM `company` c
JOIN `industry` i ON i.industry_id = c.industry_id
JOIN `user_account` u ON u.user_id = c.user_id AND u.is_active = 1;

CREATE OR REPLACE VIEW `v_eo_public_profile` AS
SELECT
  eo.user_id AS eo_id,
  eo.name,
  ot.organization_type_id,
  ot.name AS organization_type,
  eo.description,
  eo.location,
  eo.logo_ref,
  eo.website,
  eo.social_media,
  CASE WHEN eo.show_contact = 1 THEN eo.pic_name ELSE NULL END AS pic_name,
  CASE WHEN eo.show_contact = 1 THEN eo.pic_contact ELSE NULL END AS pic_contact,
  eo.show_contact,
  eo.avatar_color,
  u.verification_status
FROM `event_organizer` eo
JOIN `organization_type` ot ON ot.organization_type_id = eo.organization_type_id
JOIN `user_account` u ON u.user_id = eo.user_id AND u.is_active = 1;

CREATE OR REPLACE VIEW `v_company_partner_kami` AS
SELECT DISTINCT
  p.company_id,
  eo.user_id AS eo_id,
  eo.name AS eo_name,
  eo.logo_ref,
  eo.avatar_color,
  eo.location AS eo_location,
  e.event_id,
  e.name AS event_name,
  a.decided_at
FROM `partner_display_approval` a
JOIN `proposal` p ON p.proposal_id = a.proposal_id AND p.status = 'ACCEPTED'
JOIN `event` e ON e.event_id = p.event_id
JOIN `event_organizer` eo ON eo.user_id = e.eo_id
WHERE a.status = 'APPROVED';

CREATE OR REPLACE VIEW `v_proposal_summary` AS
SELECT
  p.company_id,
  e.eo_id,
  p.status,
  COUNT(*) AS total_count
FROM `proposal` p
JOIN `event` e ON e.event_id = p.event_id
GROUP BY p.company_id, e.eo_id, p.status;

CREATE OR REPLACE VIEW `v_reminder_candidates` AS
SELECT
  p.proposal_id,
  p.event_id,
  p.company_id,
  e.eo_id,
  e.name AS event_name,
  c.name AS company_name,
  eo.name AS eo_name,
  p.opened_at,
  TIMESTAMPDIFF(DAY, p.opened_at, NOW()) AS days_in_review
FROM `proposal` p
JOIN `event` e ON e.event_id = p.event_id
JOIN `company` c ON c.user_id = p.company_id
JOIN `event_organizer` eo ON eo.user_id = e.eo_id
WHERE p.status = 'IN_REVIEW'
  AND p.opened_at < NOW() - INTERVAL 30 DAY;

-- ============================================================================
-- 7. SEED LOOKUP DATA
-- ============================================================================

INSERT INTO `industry` (`industry_id`, `name`) VALUES
(1, 'Sustainability & Green Tech'),
(2, 'Technology & Software'),
(3, 'Lifestyle & Creative'),
(4, 'FMCG (Food & Beverage)'),
(5, 'Finance & Fintech'),
(6, 'Education & EdTech'),
(7, 'Healthcare & Wellness'),
(8, 'Telecommunications & Media');

INSERT INTO `organization_type` (`organization_type_id`, `name`) VALUES
(1, 'Creative Community'),
(2, 'Technology Community'),
(3, 'Student Organization / BEM'),
(4, 'Community Organizer'),
(5, 'Campus Event Committee'),
(6, 'Sports & Esports Club'),
(7, 'Non-Profit / Social Impact NGO');

INSERT INTO `sponsorship_interest` (`interest_id`, `name`) VALUES
(1, 'Seminar & Conference'),
(2, 'Workshop & Bootcamp'),
(3, 'Community Event'),
(4, 'Competition & Hackathon'),
(5, 'Festival & Exhibition'),
(6, 'Sustainability & CSR Summit'),
(7, 'Sports & Wellness'),
(8, 'Campus Activation');

INSERT INTO `sponsorship_objective` (`objective_id`, `name`) VALUES
(1, 'Brand Awareness'),
(2, 'CSR / TJSL Impact'),
(3, 'Community Engagement'),
(4, 'Product Sampling & Activation'),
(5, 'Lead Generation'),
(6, 'Talent Acquisition & Employer Branding');

INSERT INTO `event_category` (`category_id`, `name`) VALUES
(1, 'Seminar'),
(2, 'Workshop'),
(3, 'Competition'),
(4, 'Community Event'),
(5, 'Festival'),
(6, 'Exhibition'),
(7, 'Sports Event'),
(8, 'Concert & Art');

INSERT INTO `target_audience` (`audience_id`, `name`) VALUES
(1, 'Mahasiswa'),
(2, 'Profesional Muda'),
(3, 'Komunitas'),
(4, 'Masyarakat Umum'),
(5, 'Pelajar SMA/SMK'),
(6, 'UMKM & Startup Founder');

INSERT INTO `response_reason` (`reason_id`, `reason_type`, `label`, `requires_note`) VALUES
(1, 'ACCEPT', 'Relevant to CSR/social impact program', 0),
(2, 'ACCEPT', 'Target audience matches market', 0),
(3, 'ACCEPT', 'Sponsorship benefits suitable', 0),
(4, 'ACCEPT', 'Aligns with company goals', 0),
(5, 'ACCEPT', 'Other', 0),
(6, 'REJECT', 'Funding too high', 0),
(7, 'REJECT', 'Sponsorship benefits not suitable', 0),
(8, 'REJECT', 'Event not relevant', 0),
(9, 'REJECT', 'Timing not suitable', 0),
(10, 'REJECT', 'Other', 1);
