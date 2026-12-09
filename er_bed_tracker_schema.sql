-- ============================================================
-- Real-Time ER & Bed Capacity Tracker - MySQL 8 schema
-- Matches the SRS and er_bed_tracker_schema.dbml
-- ============================================================

CREATE DATABASE IF NOT EXISTS er_bed_tracker
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE er_bed_tracker;

-- ------------------------------------------------------------
-- Hospital
-- ------------------------------------------------------------
CREATE TABLE Hospital (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  hospital_name   VARCHAR(150) NOT NULL,
  address         VARCHAR(255) NOT NULL,
  latitude        DECIMAL(9,6) NOT NULL,
  longitude       DECIMAL(9,6) NOT NULL,
  contact_number  VARCHAR(30),
  email           VARCHAR(150),
  er_status       ENUM('open','on_diversion') NOT NULL DEFAULT 'open',
  is_suspended    BOOLEAN NOT NULL DEFAULT FALSE,   -- suspended hospitals are hidden from search
  last_updated_at TIMESTAMP NULL,                   -- shown in search; warn if older than 30 minutes
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_hospital_location (latitude, longitude)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Ambulance (platform-wide, registered by the system administrator)
-- ------------------------------------------------------------
CREATE TABLE Ambulance (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  plate           VARCHAR(20) NOT NULL UNIQUE,
  status          ENUM('available','en_route','arrived','out_of_service') NOT NULL DEFAULT 'available',
  latitude        DECIMAL(9,6),
  longitude       DECIMAL(9,6),
  last_updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- User (all roles log in through this table)
-- ------------------------------------------------------------
CREATE TABLE `User` (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  hospital_id   INT NULL,   -- required for hospital_admin, doctor, nurse; NULL for system_admin and ambulance_crew
  ambulance_id  INT NULL,   -- only for ambulance_crew
  role          ENUM('system_admin','hospital_admin','doctor','nurse','ambulance_crew') NOT NULL,
  first_name    VARCHAR(80) NOT NULL,
  last_name     VARCHAR(80) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,              -- store password_hash() output, never plain text
  status        ENUM('active','suspended') NOT NULL DEFAULT 'active',
  created_by    INT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_user_hospital  FOREIGN KEY (hospital_id)  REFERENCES Hospital(id),
  CONSTRAINT fk_user_ambulance FOREIGN KEY (ambulance_id) REFERENCES Ambulance(id),
  CONSTRAINT fk_user_creator   FOREIGN KEY (created_by)   REFERENCES `User`(id),
  CONSTRAINT chk_user_hospital CHECK (
    (role IN ('hospital_admin','doctor','nurse') AND hospital_id IS NOT NULL)
    OR (role IN ('system_admin','ambulance_crew') AND hospital_id IS NULL)
  ),
  CONSTRAINT chk_user_ambulance CHECK (ambulance_id IS NULL OR role = 'ambulance_crew')
) ENGINE=InnoDB;

-- Doctor and Nurse keep only role-specific fields (name, email, hospital are in `User`)
CREATE TABLE Doctor (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL UNIQUE,
  specialty      VARCHAR(100),
  contact_number VARCHAR(30),
  available      BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT fk_doctor_user FOREIGN KEY (user_id) REFERENCES `User`(id)
) ENGINE=InnoDB;

CREATE TABLE Nurse (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  user_id   INT NOT NULL UNIQUE,
  time_in   TIME,
  time_out  TIME,
  available BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT fk_nurse_user FOREIGN KEY (user_id) REFERENCES `User`(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Bed
-- ------------------------------------------------------------
CREATE TABLE Bed (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  hospital_id     INT NOT NULL,
  bed_type        ENUM('er','icu','general','pediatric') NOT NULL,
  status          ENUM('available','occupied','reserved','cleaning','out_of_service') NOT NULL DEFAULT 'available',
  is_active       BOOLEAN NOT NULL DEFAULT TRUE,    -- deactivate instead of delete
  last_updated_at TIMESTAMP NULL,
  updated_by      INT NULL,
  CONSTRAINT fk_bed_hospital FOREIGN KEY (hospital_id) REFERENCES Hospital(id),
  CONSTRAINT fk_bed_user     FOREIGN KEY (updated_by)  REFERENCES `User`(id),
  INDEX idx_bed_hospital_status (hospital_id, status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Patient
-- ------------------------------------------------------------
CREATE TABLE Patient (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  hospital_id    INT NOT NULL,
  first_name     VARCHAR(80) NOT NULL,
  last_name      VARCHAR(80) NOT NULL,
  age            INT,
  sex            VARCHAR(10),
  phone_number   VARCHAR(30),
  main_complaint VARCHAR(255) NOT NULL,
  arrival_mode   ENUM('walk_in','ambulance') NOT NULL,
  priority_level TINYINT NULL,                      -- 1 = most critical, 5 = least critical
  status         ENUM('waiting','admitted','discharged','transferred') NOT NULL DEFAULT 'waiting',
  registered_by  INT NULL,
  registered_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_patient_hospital FOREIGN KEY (hospital_id)   REFERENCES Hospital(id),
  CONSTRAINT fk_patient_user     FOREIGN KEY (registered_by) REFERENCES `User`(id),
  CONSTRAINT chk_patient_priority CHECK (priority_level IS NULL OR priority_level BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- BedAssignment: one row per bed stay (keeps history for reports)
-- Current patient of a bed = row where time_freed IS NULL.
-- The generated columns make MySQL reject a second open stay for the same bed or patient.
-- ------------------------------------------------------------
CREATE TABLE BedAssignment (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  bed_id        INT NOT NULL,
  patient_id    INT NOT NULL,
  assigned_by   INT NULL,
  time_occupied TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  time_freed    TIMESTAMP NULL,
  open_bed_id     INT GENERATED ALWAYS AS (CASE WHEN time_freed IS NULL THEN bed_id END) STORED,
  open_patient_id INT GENERATED ALWAYS AS (CASE WHEN time_freed IS NULL THEN patient_id END) STORED,
  CONSTRAINT fk_assign_bed     FOREIGN KEY (bed_id)      REFERENCES Bed(id),
  CONSTRAINT fk_assign_patient FOREIGN KEY (patient_id)  REFERENCES Patient(id),
  CONSTRAINT fk_assign_user    FOREIGN KEY (assigned_by) REFERENCES `User`(id),
  UNIQUE KEY uq_one_open_stay_per_bed     (open_bed_id),
  UNIQUE KEY uq_one_open_stay_per_patient (open_patient_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Equipment
-- ------------------------------------------------------------
CREATE TABLE Equipment (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  hospital_id     INT NOT NULL,
  equipment_name  VARCHAR(100) NOT NULL,
  equipment_type  VARCHAR(50)  NOT NULL,            -- e.g. CT scan, X-ray, ventilator
  location        VARCHAR(100),
  status          ENUM('available','in_use','under_maintenance','out_of_service') NOT NULL DEFAULT 'available',
  last_updated_at TIMESTAMP NULL,
  updated_by      INT NULL,
  CONSTRAINT fk_equipment_hospital FOREIGN KEY (hospital_id) REFERENCES Hospital(id),
  CONSTRAINT fk_equipment_user     FOREIGN KEY (updated_by)  REFERENCES `User`(id),
  INDEX idx_equipment_hospital_type (hospital_id, equipment_type)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- AmbulanceAlert (pre-arrival alerts)
-- ------------------------------------------------------------
CREATE TABLE AmbulanceAlert (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  ambulance_id      INT NOT NULL,
  hospital_id       INT NOT NULL,                   -- hospital the alert is sent to
  sent_by           INT NOT NULL,
  patient_condition VARCHAR(255) NOT NULL,
  priority_level    TINYINT NULL,
  eta               TIMESTAMP NOT NULL,
  equipment_needed  VARCHAR(150),
  status            ENUM('pending','accepted','diverted','no_response','cancelled','arrived') NOT NULL DEFAULT 'pending',
  response_reason   VARCHAR(255),                   -- reason when diverted
  responded_by      INT NULL,
  reserved_bed_id   INT NULL,                       -- set when accepted
  sent_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  responded_at      TIMESTAMP NULL,
  CONSTRAINT fk_alert_ambulance FOREIGN KEY (ambulance_id)    REFERENCES Ambulance(id),
  CONSTRAINT fk_alert_hospital  FOREIGN KEY (hospital_id)     REFERENCES Hospital(id),
  CONSTRAINT fk_alert_sender    FOREIGN KEY (sent_by)         REFERENCES `User`(id),
  CONSTRAINT fk_alert_responder FOREIGN KEY (responded_by)    REFERENCES `User`(id),
  CONSTRAINT fk_alert_bed       FOREIGN KEY (reserved_bed_id) REFERENCES Bed(id),
  CONSTRAINT chk_alert_priority CHECK (priority_level IS NULL OR priority_level BETWEEN 1 AND 5),
  INDEX idx_alert_hospital_status (hospital_id, status, sent_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Notification
-- ------------------------------------------------------------
CREATE TABLE Notification (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  message VARCHAR(255) NOT NULL,
  is_read BOOLEAN NOT NULL DEFAULT FALSE,
  sent_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES `User`(id),
  INDEX idx_notification_user_read (user_id, is_read)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Log tables (SRS: record who changed what and when)
-- ------------------------------------------------------------
CREATE TABLE BedStatusLog (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  bed_id     INT NOT NULL,
  old_status ENUM('available','occupied','reserved','cleaning','out_of_service') NULL,
  new_status ENUM('available','occupied','reserved','cleaning','out_of_service') NOT NULL,
  changed_by INT NULL,
  changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_bedlog_bed  FOREIGN KEY (bed_id)     REFERENCES Bed(id),
  CONSTRAINT fk_bedlog_user FOREIGN KEY (changed_by) REFERENCES `User`(id)
) ENGINE=InnoDB;

CREATE TABLE EquipmentStatusLog (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  equipment_id INT NOT NULL,
  old_status   ENUM('available','in_use','under_maintenance','out_of_service') NULL,
  new_status   ENUM('available','in_use','under_maintenance','out_of_service') NOT NULL,
  changed_by   INT NULL,
  changed_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_eqlog_equipment FOREIGN KEY (equipment_id) REFERENCES Equipment(id),
  CONSTRAINT fk_eqlog_user      FOREIGN KEY (changed_by)   REFERENCES `User`(id)
) ENGINE=InnoDB;

CREATE TABLE UserAccountLog (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,                             -- account that was created, changed or suspended
  action  VARCHAR(30) NOT NULL,                     -- created, updated, suspended, reactivated
  done_by INT NULL,
  done_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_acclog_user    FOREIGN KEY (user_id) REFERENCES `User`(id),
  CONSTRAINT fk_acclog_done_by FOREIGN KEY (done_by) REFERENCES `User`(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Public availability view (what the hospital search page reads)
-- Shows counts and statuses only - no patient data.
-- ------------------------------------------------------------
CREATE VIEW v_hospital_availability AS
SELECT
  h.id,
  h.hospital_name,
  h.address,
  h.latitude,
  h.longitude,
  h.er_status,
  h.last_updated_at,
  (h.last_updated_at IS NULL OR h.last_updated_at < NOW() - INTERVAL 30 MINUTE) AS is_stale,
  (SELECT COUNT(*) FROM Bed b WHERE b.hospital_id = h.id AND b.is_active AND b.status = 'available' AND b.bed_type = 'er')        AS er_beds_available,
  (SELECT COUNT(*) FROM Bed b WHERE b.hospital_id = h.id AND b.is_active AND b.status = 'available' AND b.bed_type = 'icu')       AS icu_beds_available,
  (SELECT COUNT(*) FROM Bed b WHERE b.hospital_id = h.id AND b.is_active AND b.status = 'available' AND b.bed_type = 'general')   AS general_beds_available,
  (SELECT COUNT(*) FROM Bed b WHERE b.hospital_id = h.id AND b.is_active AND b.status = 'available' AND b.bed_type = 'pediatric') AS pediatric_beds_available,
  (SELECT COUNT(*) FROM Equipment e WHERE e.hospital_id = h.id AND e.equipment_type = 'CT scan' AND e.status = 'available')        AS ct_scan_available
FROM Hospital h
WHERE h.is_suspended = FALSE;

-- ------------------------------------------------------------
-- Example: assign a bed safely (run inside a transaction so two nurses cannot take the same bed)
--
-- START TRANSACTION;
--   SELECT status FROM Bed WHERE id = :bed_id FOR UPDATE;           -- lock the bed row
--   -- continue only if status = 'available' or 'reserved'
--   INSERT INTO BedAssignment (bed_id, patient_id, assigned_by) VALUES (:bed_id, :patient_id, :user_id);
--   UPDATE Bed SET status = 'occupied', last_updated_at = NOW(), updated_by = :user_id WHERE id = :bed_id;
--   UPDATE Hospital SET last_updated_at = NOW() WHERE id = :hospital_id;
-- COMMIT;
-- ============================================================
