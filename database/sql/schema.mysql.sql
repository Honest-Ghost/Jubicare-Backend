-- Jubicare — MySQL 8 / MariaDB 10.6 schema
-- Source: docs/03_DATA_MODEL.md §1 (kept identical). InnoDB, utf8mb4_unicode_ci, timestamps in UTC.
-- Load: mysql -u root -p jubicare < docs/handoff/schema.mysql.sql   then   seed.sql

CREATE DATABASE IF NOT EXISTS jubicare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE jubicare;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ───────── Tenancy & branding ─────────
CREATE TABLE partners (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  short_name VARCHAR(50) NOT NULL,
  legal_name VARCHAR(200) NOT NULL,
  logo_url VARCHAR(500) NULL,
  tech_partner_name VARCHAR(150) NOT NULL DEFAULT 'Technology Partner',
  primary_color CHAR(7) NOT NULL DEFAULT '#0B4F9E',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sponsors (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  partner_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  logo_url VARCHAR(500) NULL,
  tagline VARCHAR(200) NULL,
  CONSTRAINT fk_sponsors_partner FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────── Identity ─────────
CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  partner_id BIGINT UNSIGNED NOT NULL,
  role ENUM('ADMIN','COUNSELLOR','DOCTOR','PHARMACIST') NOT NULL,
  username VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  failed_login_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME(3) NULL,
  last_login_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_users_partner_username (partner_id, username),
  CONSTRAINT fk_users_partner FOREIGN KEY (partner_id) REFERENCES partners(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE refresh_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME(3) NOT NULL,
  revoked_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_refresh_token_hash (token_hash),
  KEY ix_refresh_user (user_id),
  CONSTRAINT fk_refresh_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE captcha_challenges (
  id CHAR(36) NOT NULL PRIMARY KEY,
  answer_hash CHAR(64) NOT NULL,
  expires_at DATETIME(3) NOT NULL,
  used_at DATETIME(3) NULL,
  KEY ix_captcha_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────── Geography (master) ─────────
CREATE TABLE states (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,         -- shown as "State Code"
  name VARCHAR(100) NOT NULL,
  UNIQUE KEY uq_states_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE districts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,         -- "District Code"
  state_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  UNIQUE KEY uq_districts_state_name (state_id, name),
  CONSTRAINT fk_districts_state FOREIGN KEY (state_id) REFERENCES states(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE blocks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,         -- "Block Code"
  state_id BIGINT UNSIGNED NOT NULL,
  district_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  UNIQUE KEY uq_blocks_district_name (district_id, name),
  KEY ix_blocks_state (state_id),
  CONSTRAINT fk_blocks_state FOREIGN KEY (state_id) REFERENCES states(id),
  CONSTRAINT fk_blocks_district FOREIGN KEY (district_id) REFERENCES districts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE villages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,         -- "Village ID"
  state_id BIGINT UNSIGNED NOT NULL,
  district_id BIGINT UNSIGNED NOT NULL,
  block_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  UNIQUE KEY uq_villages_block_name (block_id, name),
  KEY ix_villages_district (district_id),
  KEY ix_villages_state (state_id),
  CONSTRAINT fk_villages_state FOREIGN KEY (state_id) REFERENCES states(id),
  CONSTRAINT fk_villages_district FOREIGN KEY (district_id) REFERENCES districts(id),
  CONSTRAINT fk_villages_block FOREIGN KEY (block_id) REFERENCES blocks(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────── Clinical masters ─────────
CREATE TABLE diseases (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,         -- "Disease ID"
  name VARCHAR(255) NOT NULL,
  UNIQUE KEY uq_diseases_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE symptoms (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,         -- "Symptom ID"
  name VARCHAR(255) NOT NULL,
  UNIQUE KEY uq_symptoms_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE medicines (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  UNIQUE KEY uq_medicines_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────── Files ─────────
CREATE TABLE attachments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  partner_id BIGINT UNSIGNED NOT NULL,
  kind ENUM('PROFILE_IMAGE','SIGNATURE','PRESCRIPTION','ACTIVITY_PHOTO','ATTENDANCE_PHOTO') NOT NULL,
  storage_key VARCHAR(255) NOT NULL,
  mime VARCHAR(100) NOT NULL,
  size_bytes INT UNSIGNED NOT NULL,
  uploaded_by BIGINT UNSIGNED NOT NULL,
  activity_id BIGINT UNSIGNED NULL,
  attendance_id BIGINT UNSIGNED NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_att_activity (activity_id),
  KEY ix_att_attendance (attendance_id),
  CONSTRAINT fk_att_partner FOREIGN KEY (partner_id) REFERENCES partners(id),
  CONSTRAINT fk_att_user FOREIGN KEY (uploaded_by) REFERENCES users(id)
  -- fk to activities / attendance_logs added below (circular creation order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────── Staff ─────────
CREATE TABLE staff_profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  partner_id BIGINT UNSIGNED NOT NULL,
  role ENUM('COUNSELLOR','DOCTOR','PHARMACIST') NOT NULL,
  full_name VARCHAR(200) NOT NULL,
  registration_no VARCHAR(100) NULL,                  -- doctors
  contact_no VARCHAR(15) NOT NULL,
  applicable ENUM('BOTH','WEB','MOBILE') NOT NULL DEFAULT 'BOTH',
  state_id BIGINT UNSIGNED NOT NULL,
  district_id BIGINT UNSIGNED NOT NULL,
  block_id BIGINT UNSIGNED NULL,
  village_id BIGINT UNSIGNED NULL,
  degree VARCHAR(100) NULL,                           -- doctors
  address VARCHAR(500) NULL,
  description TEXT NULL,
  status ENUM('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  profile_image_id BIGINT UNSIGNED NULL,
  signature_image_id BIGINT UNSIGNED NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_staff_user (user_id),
  UNIQUE KEY uq_staff_partner_regno (partner_id, registration_no),
  KEY ix_staff_partner_role_status (partner_id, role, status),
  CONSTRAINT fk_staff_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_staff_partner FOREIGN KEY (partner_id) REFERENCES partners(id),
  CONSTRAINT fk_staff_state FOREIGN KEY (state_id) REFERENCES states(id),
  CONSTRAINT fk_staff_district FOREIGN KEY (district_id) REFERENCES districts(id),
  CONSTRAINT fk_staff_block FOREIGN KEY (block_id) REFERENCES blocks(id),
  CONSTRAINT fk_staff_village FOREIGN KEY (village_id) REFERENCES villages(id),
  CONSTRAINT fk_staff_profile_img FOREIGN KEY (profile_image_id) REFERENCES attachments(id),
  CONSTRAINT fk_staff_signature FOREIGN KEY (signature_image_id) REFERENCES attachments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE staff_block_access (
  staff_id BIGINT UNSIGNED NOT NULL,
  block_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (staff_id, block_id),
  CONSTRAINT fk_sba_staff FOREIGN KEY (staff_id) REFERENCES staff_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_sba_block FOREIGN KEY (block_id) REFERENCES blocks(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE staff_village_access (
  staff_id BIGINT UNSIGNED NOT NULL,
  village_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (staff_id, village_id),
  CONSTRAINT fk_sva_staff FOREIGN KEY (staff_id) REFERENCES staff_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_sva_village FOREIGN KEY (village_id) REFERENCES villages(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────── Families & patients ─────────
CREATE TABLE families (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  partner_id BIGINT UNSIGNED NOT NULL,
  code_root VARCHAR(80) NOT NULL,                     -- "{part1}-{part2}" of the Unique Code
  head_name VARCHAR(200) NOT NULL,
  total_members SMALLINT UNSIGNED NOT NULL,
  employment VARCHAR(40) NOT NULL,                    -- key from contracts EMPLOYMENT options
  income VARCHAR(40) NOT NULL,                        -- key from contracts INCOME options
  contact_no VARCHAR(15) NOT NULL,
  village_id BIGINT UNSIGNED NOT NULL,
  block_id BIGINT UNSIGNED NOT NULL,
  district_id BIGINT UNSIGNED NOT NULL,
  state_id BIGINT UNSIGNED NOT NULL,
  registered_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_families_code (partner_id, code_root),
  KEY ix_families_village (partner_id, village_id),
  CONSTRAINT fk_fam_partner FOREIGN KEY (partner_id) REFERENCES partners(id),
  CONSTRAINT fk_fam_village FOREIGN KEY (village_id) REFERENCES villages(id),
  CONSTRAINT fk_fam_block FOREIGN KEY (block_id) REFERENCES blocks(id),
  CONSTRAINT fk_fam_district FOREIGN KEY (district_id) REFERENCES districts(id),
  CONSTRAINT fk_fam_state FOREIGN KEY (state_id) REFERENCES states(id),
  CONSTRAINT fk_fam_regby FOREIGN KEY (registered_by) REFERENCES staff_profiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE patients (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,        -- "Patient ID" (AUTO_INCREMENT starts at 1618001)
  partner_id BIGINT UNSIGNED NOT NULL,
  family_id BIGINT UNSIGNED NULL,
  member_no SMALLINT UNSIGNED NULL,
  unique_code VARCHAR(100) NULL,                      -- "{code_root}-{member_no}"
  name VARCHAR(200) NOT NULL,
  gender ENUM('MALE','FEMALE','OTHER') NOT NULL,
  age_years SMALLINT UNSIGNED NULL,
  age_months TINYINT UNSIGNED NULL,
  dob DATE NULL,
  contact_no VARCHAR(15) NULL,
  blood_group VARCHAR(5) NULL,
  height_cm DECIMAL(5,1) NULL,
  weight_kg DECIMAL(5,1) NULL,
  category ENUM('GENERAL','OBC','SC','ST','NA') NULL,
  is_pwd TINYINT(1) NULL,
  pin_code CHAR(6) NULL,
  address VARCHAR(500) NULL,
  national_id_enc VARBINARY(128) NULL,                -- AES-256-GCM (nonce+tag+ciphertext)
  national_id_last4 CHAR(4) NULL,
  village_id BIGINT UNSIGNED NOT NULL,
  block_id BIGINT UNSIGNED NOT NULL,
  district_id BIGINT UNSIGNED NOT NULL,
  state_id BIGINT UNSIGNED NOT NULL,
  registered_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_patients_unique_code (unique_code),
  KEY ix_patients_partner_village (partner_id, village_id),
  KEY ix_patients_partner_contact (partner_id, contact_no),
  KEY ix_patients_partner_name (partner_id, name),
  KEY ix_patients_district (partner_id, district_id),
  CONSTRAINT fk_pat_partner FOREIGN KEY (partner_id) REFERENCES partners(id),
  CONSTRAINT fk_pat_family FOREIGN KEY (family_id) REFERENCES families(id),
  CONSTRAINT fk_pat_village FOREIGN KEY (village_id) REFERENCES villages(id),
  CONSTRAINT fk_pat_block FOREIGN KEY (block_id) REFERENCES blocks(id),
  CONSTRAINT fk_pat_district FOREIGN KEY (district_id) REFERENCES districts(id),
  CONSTRAINT fk_pat_state FOREIGN KEY (state_id) REFERENCES states(id),
  CONSTRAINT fk_pat_regby FOREIGN KEY (registered_by) REFERENCES staff_profiles(id)
) ENGINE=InnoDB AUTO_INCREMENT=1618001 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────── Appointment / Case ─────────
CREATE TABLE appointments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  partner_id BIGINT UNSIGNED NOT NULL,
  patient_id BIGINT UNSIGNED NOT NULL,
  village_id BIGINT UNSIGNED NOT NULL,
  block_id BIGINT UNSIGNED NOT NULL,
  district_id BIGINT UNSIGNED NOT NULL,
  state_id BIGINT UNSIGNED NOT NULL,
  appointment_date DATE NOT NULL,
  counsellor_id BIGINT UNSIGNED NOT NULL,
  doctor_id BIGINT UNSIGNED NULL,                     -- NULL = Not Assigned
  pharmacist_id BIGINT UNSIGNED NULL,                 -- set on delivery
  bp_low SMALLINT UNSIGNED NULL,
  bp_high SMALLINT UNSIGNED NULL,
  sugar_mgdl DECIMAL(6,1) NULL,
  temperature_f DECIMAL(4,1) NULL,
  spo2 TINYINT UNSIGNED NULL,
  pulse_bpm SMALLINT UNSIGNED NULL,
  hemoglobin DECIMAL(4,1) NULL,
  send_prescription TINYINT(1) NOT NULL DEFAULT 0,
  taking_medication TINYINT(1) NULL,
  fee_type ENUM('PAID','FREE') NOT NULL,
  paid_amount INT UNSIGNED NULL,
  previous_prescription_id BIGINT UNSIGNED NULL,
  patient_remarks VARCHAR(1000) NULL,
  case_status ENUM('PENDING','ATTENDED') NOT NULL DEFAULT 'PENDING',
  attended_at DATETIME(3) NULL,
  doctor_remarks VARCHAR(2000) NULL,
  delivery_status ENUM('NONE','NOT_REQUIRED','PENDING','DELIVERED') NOT NULL DEFAULT 'NONE',
  delivered_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_appt_partner_date (partner_id, appointment_date),
  KEY ix_appt_doctor_status (doctor_id, case_status),
  KEY ix_appt_village_delivery (village_id, delivery_status),
  KEY ix_appt_patient_date (patient_id, appointment_date),
  KEY ix_appt_district_status (district_id, case_status),
  CONSTRAINT fk_appt_partner FOREIGN KEY (partner_id) REFERENCES partners(id),
  CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
  CONSTRAINT fk_appt_village FOREIGN KEY (village_id) REFERENCES villages(id),
  CONSTRAINT fk_appt_block FOREIGN KEY (block_id) REFERENCES blocks(id),
  CONSTRAINT fk_appt_district FOREIGN KEY (district_id) REFERENCES districts(id),
  CONSTRAINT fk_appt_state FOREIGN KEY (state_id) REFERENCES states(id),
  CONSTRAINT fk_appt_counsellor FOREIGN KEY (counsellor_id) REFERENCES staff_profiles(id),
  CONSTRAINT fk_appt_doctor FOREIGN KEY (doctor_id) REFERENCES staff_profiles(id),
  CONSTRAINT fk_appt_pharmacist FOREIGN KEY (pharmacist_id) REFERENCES staff_profiles(id),
  CONSTRAINT fk_appt_prev_rx FOREIGN KEY (previous_prescription_id) REFERENCES attachments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE appointment_symptoms (
  appointment_id BIGINT UNSIGNED NOT NULL,
  symptom_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (appointment_id, symptom_id),
  CONSTRAINT fk_as_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
  CONSTRAINT fk_as_symptom FOREIGN KEY (symptom_id) REFERENCES symptoms(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE appointment_diseases (
  appointment_id BIGINT UNSIGNED NOT NULL,
  disease_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (appointment_id, disease_id),
  CONSTRAINT fk_ad_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
  CONSTRAINT fk_ad_disease FOREIGN KEY (disease_id) REFERENCES diseases(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE prescription_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  appointment_id BIGINT UNSIGNED NOT NULL,
  medicine_id BIGINT UNSIGNED NOT NULL,
  quantity SMALLINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_rx_appt_med (appointment_id, medicine_id),
  CONSTRAINT fk_rx_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
  CONSTRAINT fk_rx_med FOREIGN KEY (medicine_id) REFERENCES medicines(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────── Maternal health ─────────
CREATE TABLE pregnant_records (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  partner_id BIGINT UNSIGNED NOT NULL,
  patient_id BIGINT UNSIGNED NOT NULL,
  trimester ENUM('FIRST','SECOND','THIRD') NOT NULL,
  lmp_date DATE NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_preg_patient (patient_id),
  CONSTRAINT fk_preg_partner FOREIGN KEY (partner_id) REFERENCES partners(id),
  CONSTRAINT fk_preg_patient FOREIGN KEY (patient_id) REFERENCES patients(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pregnant_calls (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  record_id BIGINT UNSIGNED NOT NULL,
  called_by BIGINT UNSIGNED NULL,
  called_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  outcome ENUM('NOT_CALLED','CONNECTED','NO_ANSWER','SWITCHED_OFF','WRONG_NUMBER') NOT NULL,
  KEY ix_calls_record (record_id, called_at),
  CONSTRAINT fk_calls_record FOREIGN KEY (record_id) REFERENCES pregnant_records(id) ON DELETE CASCADE,
  CONSTRAINT fk_calls_staff FOREIGN KEY (called_by) REFERENCES staff_profiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────── Field operations ─────────
CREATE TABLE activities (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  partner_id BIGINT UNSIGNED NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  type VARCHAR(40) NOT NULL,                          -- key from contracts ACTIVITY_TYPES
  topic VARCHAR(300) NOT NULL,                        -- shown as "Agenda of training"
  activity_date DATE NOT NULL,
  village_id BIGINT UNSIGNED NOT NULL,
  district_id BIGINT UNSIGNED NOT NULL,
  state_id BIGINT UNSIGNED NOT NULL,
  total_male INT UNSIGNED NOT NULL,
  total_female INT UNSIGNED NOT NULL,
  status ENUM('DRAFT','SUBMITTED') NOT NULL DEFAULT 'DRAFT',
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_act_partner_date (partner_id, activity_date),
  KEY ix_act_creator (created_by, status),
  CONSTRAINT fk_act_partner FOREIGN KEY (partner_id) REFERENCES partners(id),
  CONSTRAINT fk_act_creator FOREIGN KEY (created_by) REFERENCES staff_profiles(id),
  CONSTRAINT fk_act_village FOREIGN KEY (village_id) REFERENCES villages(id),
  CONSTRAINT fk_act_district FOREIGN KEY (district_id) REFERENCES districts(id),
  CONSTRAINT fk_act_state FOREIGN KEY (state_id) REFERENCES states(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attendance_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  partner_id BIGINT UNSIGNED NOT NULL,
  counsellor_id BIGINT UNSIGNED NOT NULL,
  log_date DATE NOT NULL,
  doctor_present TINYINT(1) NOT NULL DEFAULT 0,
  pharmacist_present TINYINT(1) NOT NULL DEFAULT 0,
  driver_present TINYINT(1) NOT NULL DEFAULT 0,
  district_id BIGINT UNSIGNED NOT NULL,
  village_id BIGINT UNSIGNED NOT NULL,
  total_collection DECIMAL(10,2) NOT NULL,
  mmu_start_km DECIMAL(8,1) NOT NULL,
  mmu_end_km DECIMAL(8,1) NOT NULL,
  total_run_km DECIMAL(8,1) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_att_counsellor_date (counsellor_id, log_date),
  CONSTRAINT fk_attlog_partner FOREIGN KEY (partner_id) REFERENCES partners(id),
  CONSTRAINT fk_attlog_counsellor FOREIGN KEY (counsellor_id) REFERENCES staff_profiles(id),
  CONSTRAINT fk_attlog_district FOREIGN KEY (district_id) REFERENCES districts(id),
  CONSTRAINT fk_attlog_village FOREIGN KEY (village_id) REFERENCES villages(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE device_reports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  partner_id BIGINT UNSIGNED NOT NULL,
  counsellor_id BIGINT UNSIGNED NOT NULL,
  report_date DATE NOT NULL,
  bp_machine ENUM('WORKING','NOT_WORKING','NA','PURCHASE_REQUESTED') NOT NULL,
  sugar_machine ENUM('WORKING','NOT_WORKING','NA','PURCHASE_REQUESTED') NOT NULL,
  hemoglobin_machine ENUM('WORKING','NOT_WORKING','NA','PURCHASE_REQUESTED') NOT NULL,
  weight_machine ENUM('WORKING','NOT_WORKING','NA','PURCHASE_REQUESTED') NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_dev_counsellor_date (counsellor_id, report_date),
  CONSTRAINT fk_dev_partner FOREIGN KEY (partner_id) REFERENCES partners(id),
  CONSTRAINT fk_dev_counsellor FOREIGN KEY (counsellor_id) REFERENCES staff_profiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────── Medicine supply ─────────
CREATE TABLE medicine_stock (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pharmacist_id BIGINT UNSIGNED NOT NULL,
  medicine_id BIGINT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_stock_pharm_med (pharmacist_id, medicine_id),
  CONSTRAINT fk_stock_pharm FOREIGN KEY (pharmacist_id) REFERENCES staff_profiles(id),
  CONSTRAINT fk_stock_med FOREIGN KEY (medicine_id) REFERENCES medicines(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE medicine_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  partner_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(20) NOT NULL,                          -- e.g. CHI2884 = first 3 letters of district + (1000 + id)
  requested_by BIGINT UNSIGNED NOT NULL,              -- users.id
  state_id BIGINT UNSIGNED NOT NULL,
  district_id BIGINT UNSIGNED NOT NULL,
  status ENUM('REQUESTED','DISPATCHED','DELIVERED') NOT NULL DEFAULT 'REQUESTED',
  requested_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  dispatched_at DATETIME(3) NULL,
  delivered_at DATETIME(3) NULL,
  UNIQUE KEY uq_medreq_code (code),
  KEY ix_medreq_partner_status (partner_id, status),
  CONSTRAINT fk_medreq_partner FOREIGN KEY (partner_id) REFERENCES partners(id),
  CONSTRAINT fk_medreq_user FOREIGN KEY (requested_by) REFERENCES users(id),
  CONSTRAINT fk_medreq_state FOREIGN KEY (state_id) REFERENCES states(id),
  CONSTRAINT fk_medreq_district FOREIGN KEY (district_id) REFERENCES districts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE medicine_request_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_id BIGINT UNSIGNED NOT NULL,
  medicine_id BIGINT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  CONSTRAINT fk_mri_req FOREIGN KEY (request_id) REFERENCES medicine_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_mri_med FOREIGN KEY (medicine_id) REFERENCES medicines(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE medicine_request_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_id BIGINT UNSIGNED NOT NULL,
  from_status ENUM('REQUESTED','DISPATCHED','DELIVERED') NULL,
  to_status ENUM('REQUESTED','DISPATCHED','DELIVERED') NOT NULL,
  changed_by BIGINT UNSIGNED NOT NULL,
  changed_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_mrh_req (request_id),
  CONSTRAINT fk_mrh_req FOREIGN KEY (request_id) REFERENCES medicine_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_mrh_user FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────── Late foreign keys (circular dependencies) ─────────
ALTER TABLE attachments
  ADD CONSTRAINT fk_att_activity   FOREIGN KEY (activity_id)   REFERENCES activities(id)      ON DELETE CASCADE,
  ADD CONSTRAINT fk_att_attendance FOREIGN KEY (attendance_id) REFERENCES attendance_logs(id) ON DELETE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;
