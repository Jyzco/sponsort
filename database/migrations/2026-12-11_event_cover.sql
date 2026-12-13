-- Migrasi: foto Event opsional (11 Des 2026)
-- Jalankan sekali di phpMyAdmin (database sponsort_db, tab SQL) bila database dibuat sebelum fitur ini.
-- Aman dijalankan ulang. Data yang sudah ada tidak berubah.

USE `sponsort_db`;

ALTER TABLE `event`
  ADD COLUMN IF NOT EXISTS `cover_ref` VARCHAR(255) NULL COMMENT 'Foto Event opsional (assets/uploads/event-covers)' AFTER `description`;

CREATE OR REPLACE VIEW `v_event_discovery` AS
SELECT
  e.event_id,
  e.eo_id,
  e.name,
  e.start_date,
  e.end_date,
  e.location,
  e.description,
  e.cover_ref,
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
