<?php

require_once __DIR__ . '/dbConfig.php';

// ---------- Users (all roles share this one table) ----------

function getUserByEmail($pdo, $email) {
    $sql = "SELECT * FROM `User` WHERE email = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);
    return $stmt->fetch();
}

function countSystemAdmins($pdo) {
    $sql = "SELECT COUNT(*) AS c FROM `User` WHERE role = 'system_admin'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return (int) $stmt->fetch()['c'];
}

function insertSystemAdmin($pdo, $firstName, $lastName, $email, $password) {
    $sql = "INSERT INTO `User` (role, first_name, last_name, email, password_hash)
            VALUES ('system_admin', ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$firstName, $lastName, $email, password_hash($password, PASSWORD_DEFAULT)]);
}

// ---------- Public hospital search (no login required) ----------

function getHospitalAvailability($pdo) {
    $sql = "SELECT * FROM v_hospital_availability ORDER BY hospital_name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}


// ---------- Account activity log (who created/changed/suspended an account, and when) ----------

function logAccountAction($pdo, $user_id, $action, $done_by) {
    $sql = "INSERT INTO UserAccountLog (user_id, action, done_by) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$user_id, $action, $done_by]);
}

// ---------- Hospitals (System Administrator) ----------

function insertHospital($pdo, $name, $address, $lat, $long, $contact, $email) {
    $sql = "INSERT INTO Hospital (hospital_name, address, latitude, longitude, contact_number, email)
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$name, $address, $lat, $long, $contact, $email]);
    return $pdo->lastInsertId();
}

function getAllHospitals($pdo) {
    $sql = "SELECT * FROM Hospital ORDER BY hospital_name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getHospitalByID($pdo, $hospital_id) {
    $sql = "SELECT * FROM Hospital WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$hospital_id]);
    return $stmt->fetch();
}

function setHospitalSuspended($pdo, $hospital_id, $suspended) {
    $sql = "UPDATE Hospital SET is_suspended = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$suspended ? 1 : 0, $hospital_id]);
}

// ---------- Hospital Administrator accounts ----------

function insertHospitalAdmin($pdo, $hospital_id, $firstName, $lastName, $email, $password, $createdBy) {
    $sql = "INSERT INTO `User` (hospital_id, role, first_name, last_name, email, password_hash, created_by)
            VALUES (?, 'hospital_admin', ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$hospital_id, $firstName, $lastName, $email, password_hash($password, PASSWORD_DEFAULT), $createdBy]);
    return $pdo->lastInsertId();
}

function getHospitalAdmins($pdo, $hospital_id) {
    $sql = "SELECT * FROM `User` WHERE hospital_id = ? AND role = 'hospital_admin'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$hospital_id]);
    return $stmt->fetchAll();
}

// ---------- Ambulances & Ambulance Crew accounts ----------

function insertAmbulance($pdo, $plate) {
    $sql = "INSERT INTO Ambulance (plate) VALUES (?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$plate]);
    return $pdo->lastInsertId();
}

function getAllAmbulances($pdo) {
    $sql = "SELECT a.*,
                   u.first_name AS crew_first_name, u.last_name AS crew_last_name
            FROM Ambulance AS a
            LEFT JOIN `User` AS u ON u.ambulance_id = a.id
            ORDER BY a.plate";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getAmbulanceByID($pdo, $ambulance_id) {
    $sql = "SELECT * FROM Ambulance WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ambulance_id]);
    return $stmt->fetch();
}

function insertAmbulanceCrew($pdo, $ambulance_id, $firstName, $lastName, $email, $password, $createdBy) {
    $sql = "INSERT INTO `User` (ambulance_id, role, first_name, last_name, email, password_hash, created_by)
            VALUES (?, 'ambulance_crew', ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ambulance_id, $firstName, $lastName, $email, password_hash($password, PASSWORD_DEFAULT), $createdBy]);
    return $pdo->lastInsertId();
}


// ---------- Freshness: Hospital.last_updated_at reflects any bed/equipment/ER-status change ----------

function touchHospitalUpdated($pdo, $hospital_id) {
    $sql = "UPDATE Hospital SET last_updated_at = NOW() WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$hospital_id]);
}

function updateHospitalDetails($pdo, $hospital_id, $address, $contact, $email) {
    $sql = "UPDATE Hospital SET address = ?, contact_number = ?, email = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$address, $contact, $email, $hospital_id]);
}

function updateHospitalERStatus($pdo, $hospital_id, $erStatus) {
    $sql = "UPDATE Hospital SET er_status = ?, last_updated_at = NOW() WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$erStatus, $hospital_id]);
}

// ---------- Staff accounts (Doctor / Nurse) - Hospital Administrator manages their own hospital only ----------

function insertDoctor($pdo, $hospital_id, $firstName, $lastName, $email, $password, $specialty, $contact, $createdBy) {
    $pdo->beginTransaction();
    try {
        $sql = "INSERT INTO `User` (hospital_id, role, first_name, last_name, email, password_hash, created_by)
                VALUES (?, 'doctor', ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$hospital_id, $firstName, $lastName, $email, password_hash($password, PASSWORD_DEFAULT), $createdBy]);
        $userId = $pdo->lastInsertId();

        $sql2 = "INSERT INTO Doctor (user_id, specialty, contact_number) VALUES (?, ?, ?)";
        $stmt2 = $pdo->prepare($sql2);
        $stmt2->execute([$userId, $specialty, $contact]);

        $pdo->commit();
        return $userId;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

function insertNurse($pdo, $hospital_id, $firstName, $lastName, $email, $password, $timeIn, $timeOut, $createdBy) {
    $pdo->beginTransaction();
    try {
        $sql = "INSERT INTO `User` (hospital_id, role, first_name, last_name, email, password_hash, created_by)
                VALUES (?, 'nurse', ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$hospital_id, $firstName, $lastName, $email, password_hash($password, PASSWORD_DEFAULT), $createdBy]);
        $userId = $pdo->lastInsertId();

        $sql2 = "INSERT INTO Nurse (user_id, time_in, time_out) VALUES (?, ?, ?)";
        $stmt2 = $pdo->prepare($sql2);
        $stmt2->execute([$userId, $timeIn ?: null, $timeOut ?: null]);

        $pdo->commit();
        return $userId;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

function getStaffByHospital($pdo, $hospital_id) {
    $sql = "SELECT u.id AS user_id, u.first_name, u.last_name, u.email, u.role, u.status,
                   d.specialty, d.contact_number AS doctor_contact,
                   n.time_in, n.time_out
            FROM `User` AS u
            LEFT JOIN Doctor AS d ON d.user_id = u.id
            LEFT JOIN Nurse AS n ON n.user_id = u.id
            WHERE u.hospital_id = ? AND u.role IN ('doctor', 'nurse')
            ORDER BY u.role, u.last_name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$hospital_id]);
    return $stmt->fetchAll();
}

function getStaffByID($pdo, $user_id) {
    $sql = "SELECT u.id AS user_id, u.first_name, u.last_name, u.email, u.role, u.status, u.hospital_id,
                   d.specialty, d.contact_number AS doctor_contact,
                   n.time_in, n.time_out
            FROM `User` AS u
            LEFT JOIN Doctor AS d ON d.user_id = u.id
            LEFT JOIN Nurse AS n ON n.user_id = u.id
            WHERE u.id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

function updateStaffBasicInfo($pdo, $user_id, $firstName, $lastName, $email) {
    $sql = "UPDATE `User` SET first_name = ?, last_name = ?, email = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$firstName, $lastName, $email, $user_id]);
}

function updateDoctorDetails($pdo, $user_id, $specialty, $contact) {
    $sql = "UPDATE Doctor SET specialty = ?, contact_number = ? WHERE user_id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$specialty, $contact, $user_id]);
}

function updateNurseDetails($pdo, $user_id, $timeIn, $timeOut) {
    $sql = "UPDATE Nurse SET time_in = ?, time_out = ? WHERE user_id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$timeIn ?: null, $timeOut ?: null, $user_id]);
}

function setUserStatus($pdo, $user_id, $status) {
    $sql = "UPDATE `User` SET status = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$status, $user_id]);
}

// ---------- Beds ----------

function insertBed($pdo, $hospital_id, $bedType, $userId) {
    $sql = "INSERT INTO Bed (hospital_id, bed_type, last_updated_at, updated_by) VALUES (?, ?, NOW(), ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$hospital_id, $bedType, $userId]);
}

function getBedsByHospital($pdo, $hospital_id) {
    $sql = "SELECT b.*, u.first_name AS updated_by_first, u.last_name AS updated_by_last
            FROM Bed AS b
            LEFT JOIN `User` AS u ON b.updated_by = u.id
            WHERE b.hospital_id = ?
            ORDER BY b.bed_type, b.id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$hospital_id]);
    return $stmt->fetchAll();
}

function getBedByID($pdo, $bed_id) {
    $sql = "SELECT * FROM Bed WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$bed_id]);
    return $stmt->fetch();
}

function updateBedType($pdo, $bed_id, $bedType, $userId) {
    $sql = "UPDATE Bed SET bed_type = ?, last_updated_at = NOW(), updated_by = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$bedType, $userId, $bed_id]);
}

function setBedActive($pdo, $bed_id, $active, $userId) {
    $sql = "UPDATE Bed SET is_active = ?, last_updated_at = NOW(), updated_by = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$active ? 1 : 0, $userId, $bed_id]);
}

// ---------- Equipment ----------

function insertEquipment($pdo, $hospital_id, $name, $type, $location, $userId) {
    $sql = "INSERT INTO Equipment (hospital_id, equipment_name, equipment_type, location, last_updated_at, updated_by)
            VALUES (?, ?, ?, ?, NOW(), ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$hospital_id, $name, $type, $location, $userId]);
}

function getEquipmentByHospital($pdo, $hospital_id) {
    $sql = "SELECT e.*, u.first_name AS updated_by_first, u.last_name AS updated_by_last
            FROM Equipment AS e
            LEFT JOIN `User` AS u ON e.updated_by = u.id
            WHERE e.hospital_id = ?
            ORDER BY e.equipment_type, e.id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$hospital_id]);
    return $stmt->fetchAll();
}

function getEquipmentByID($pdo, $equipment_id) {
    $sql = "SELECT * FROM Equipment WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$equipment_id]);
    return $stmt->fetch();
}

function updateEquipmentDetails($pdo, $equipment_id, $name, $type, $location, $userId) {
    $sql = "UPDATE Equipment SET equipment_name = ?, equipment_type = ?, location = ?, last_updated_at = NOW(), updated_by = ?
            WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$name, $type, $location, $userId, $equipment_id]);
}


// ---------- Patients (ER Nurse registers; ER Nurse or Doctor sets priority; ER Doctor discharges/transfers) ----------

function insertPatient($pdo, $hospital_id, $firstName, $lastName, $age, $sex, $phone, $complaint, $arrivalMode, $registeredBy) {
    $sql = "INSERT INTO Patient (hospital_id, first_name, last_name, age, sex, phone_number, main_complaint, arrival_mode, registered_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$hospital_id, $firstName, $lastName, $age ?: null, $sex, $phone, $complaint, $arrivalMode, $registeredBy]);
}

function getPatientsByHospital($pdo, $hospital_id) {
    // Patient records are never deleted - this always returns the full history for the hospital.
    $sql = "SELECT p.*, b.id AS current_bed_id, b.bed_type AS current_bed_type
            FROM Patient AS p
            LEFT JOIN BedAssignment AS ba ON ba.patient_id = p.id AND ba.time_freed IS NULL
            LEFT JOIN Bed AS b ON b.id = ba.bed_id
            WHERE p.hospital_id = ?
            ORDER BY FIELD(p.status, 'waiting', 'admitted', 'transferred', 'discharged'), p.priority_level IS NULL, p.priority_level, p.registered_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$hospital_id]);
    return $stmt->fetchAll();
}

function getPatientByID($pdo, $patient_id) {
    $sql = "SELECT * FROM Patient WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$patient_id]);
    return $stmt->fetch();
}

function updatePatientPriority($pdo, $patient_id, $priorityLevel) {
    $sql = "UPDATE Patient SET priority_level = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$priorityLevel, $patient_id]);
}

function updatePatientStatus($pdo, $patient_id, $status) {
    $sql = "UPDATE Patient SET status = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$status, $patient_id]);
}

// ---------- Bed assignment (patient <-> bed, with history) ----------

function getAvailableBedsForAssignment($pdo, $hospital_id) {
    $sql = "SELECT * FROM Bed
            WHERE hospital_id = ? AND is_active = TRUE AND status IN ('available', 'reserved')
            ORDER BY bed_type, id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$hospital_id]);
    return $stmt->fetchAll();
}

function getCurrentAssignmentForPatient($pdo, $patient_id) {
    $sql = "SELECT ba.*, b.bed_type FROM BedAssignment AS ba
            JOIN Bed AS b ON b.id = ba.bed_id
            WHERE ba.patient_id = ? AND ba.time_freed IS NULL";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$patient_id]);
    return $stmt->fetch();
}

function logBedStatusChange($pdo, $bed_id, $oldStatus, $newStatus, $userId) {
    $sql = "INSERT INTO BedStatusLog (bed_id, old_status, new_status, changed_by) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$bed_id, $oldStatus, $newStatus, $userId]);
}

// Assigns a patient to a bed. Returns ['success' => true] or ['error' => message].
// The two UNIQUE KEYs on BedAssignment (one open stay per bed, one open stay per patient)
// are what actually stop two staff members from double-booking the same bed - this function
// just tries the insert and turns a constraint violation into a friendly message.
function assignPatientToBed($pdo, $bed_id, $patient_id, $userId) {
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT status FROM Bed WHERE id = ? FOR UPDATE");
        $stmt->execute([$bed_id]);
        $bed = $stmt->fetch();

        if (!$bed) {
            $pdo->rollBack();
            return ['error' => 'Bed not found'];
        }
        if (!in_array($bed['status'], ['available', 'reserved'], true)) {
            $pdo->rollBack();
            return ['error' => 'This bed is no longer available - someone else may have just taken it'];
        }

        $stmt2 = $pdo->prepare("INSERT INTO BedAssignment (bed_id, patient_id, assigned_by) VALUES (?, ?, ?)");
        $stmt2->execute([$bed_id, $patient_id, $userId]);

        $oldStatus = $bed['status'];
        $stmt3 = $pdo->prepare("UPDATE Bed SET status = 'occupied', last_updated_at = NOW(), updated_by = ? WHERE id = ?");
        $stmt3->execute([$userId, $bed_id]);

        logBedStatusChange($pdo, $bed_id, $oldStatus, 'occupied', $userId);

        $stmt4 = $pdo->prepare("UPDATE Patient SET status = 'admitted' WHERE id = ?");
        $stmt4->execute([$patient_id]);

        $pdo->commit();
        return ['success' => true];
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($e->getCode() == 23000) {
            return ['error' => 'This bed or patient already has an open assignment - the second attempt was rejected'];
        }
        return ['error' => 'Assignment failed'];
    }
}

// Ends a patient's current bed stay (discharge or transfer) and frees the bed into Cleaning.
function freePatientBed($pdo, $patient_id, $newPatientStatus, $userId) {
    $assignment = getCurrentAssignmentForPatient($pdo, $patient_id);
    if (!$assignment) {
        return ['error' => 'This patient does not currently occupy a bed'];
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE BedAssignment SET time_freed = NOW() WHERE id = ?");
        $stmt->execute([$assignment['id']]);

        $stmt2 = $pdo->prepare("UPDATE Bed SET status = 'cleaning', last_updated_at = NOW(), updated_by = ? WHERE id = ?");
        $stmt2->execute([$userId, $assignment['bed_id']]);
        logBedStatusChange($pdo, $assignment['bed_id'], 'occupied', 'cleaning', $userId);

        $stmt3 = $pdo->prepare("UPDATE Patient SET status = ? WHERE id = ?");
        $stmt3->execute([$newPatientStatus, $patient_id]);

        $pdo->commit();
        return ['success' => true];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['error' => 'Could not free the bed'];
    }
}

// Manual bed status change not tied to a patient assignment (e.g. Cleaning -> Available, or Out of Service).
// 'occupied' is deliberately not offered here - that only happens through assignPatientToBed().
function setBedStatusDirect($pdo, $bed_id, $newStatus, $userId) {
    $bed = getBedByID($pdo, $bed_id);
    if (!$bed) {
        return ['error' => 'Bed not found'];
    }
    $sql = "UPDATE Bed SET status = ?, last_updated_at = NOW(), updated_by = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$newStatus, $userId, $bed_id]);
    logBedStatusChange($pdo, $bed_id, $bed['status'], $newStatus, $userId);
    return ['success' => true];
}

// ---------- Equipment status ----------

function logEquipmentStatusChange($pdo, $equipment_id, $oldStatus, $newStatus, $userId) {
    $sql = "INSERT INTO EquipmentStatusLog (equipment_id, old_status, new_status, changed_by) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$equipment_id, $oldStatus, $newStatus, $userId]);
}

function setEquipmentStatus($pdo, $equipment_id, $newStatus, $userId) {
    $equipment = getEquipmentByID($pdo, $equipment_id);
    if (!$equipment) {
        return ['error' => 'Equipment not found'];
    }
    $sql = "UPDATE Equipment SET status = ?, last_updated_at = NOW(), updated_by = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$newStatus, $userId, $equipment_id]);
    logEquipmentStatusChange($pdo, $equipment_id, $equipment['status'], $newStatus, $userId);
    return ['success' => true];
}


// ---------- Lazy maintenance: run on page load instead of a cron job ----------
// There is no task scheduler in this environment, so instead of a background
// job, these two checks run whenever a page that cares about alerts or beds
// is opened. They are idempotent - running them twice does no harm, since
// each only acts on rows still in the state it is looking for.

function expireStaleAlerts($pdo) {
    // SRS: "If the hospital does not respond within 3 minutes, mark the alert No Response."
    $sql = "UPDATE AmbulanceAlert
            SET status = 'no_response', responded_at = NOW()
            WHERE status = 'pending' AND sent_at < NOW() - INTERVAL 3 MINUTE";
    $pdo->prepare($sql)->execute();
}

function releaseStaleReservedBeds($pdo) {
    // SRS: "A bed reserved for an ambulance shall be released automatically if
    // the patient has not arrived 30 minutes after ETA." Only the bed itself is
    // released here; the alert record is left as 'accepted' so its history stays intact.
    $sql = "SELECT a.id AS alert_id, a.reserved_bed_id
            FROM AmbulanceAlert AS a
            JOIN Bed AS b ON b.id = a.reserved_bed_id
            WHERE a.status = 'accepted' AND a.reserved_bed_id IS NOT NULL
              AND b.status = 'reserved' AND a.eta < NOW() - INTERVAL 30 MINUTE";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    foreach ($stmt->fetchAll() as $row) {
        logBedStatusChange($pdo, $row['reserved_bed_id'], 'reserved', 'available', null);
        $pdo->prepare("UPDATE Bed SET status = 'available', last_updated_at = NOW() WHERE id = ?")
            ->execute([$row['reserved_bed_id']]);
    }
}

// ---------- Notifications ----------

function insertNotification($pdo, $user_id, $message) {
    $sql = "INSERT INTO Notification (user_id, message) VALUES (?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$user_id, $message]);
}

function getNotificationsForUser($pdo, $user_id) {
    $sql = "SELECT * FROM Notification WHERE user_id = ? ORDER BY sent_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function getUnreadNotificationCount($pdo, $user_id) {
    $sql = "SELECT COUNT(*) AS c FROM Notification WHERE user_id = ? AND is_read = FALSE";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return (int) $stmt->fetch()['c'];
}

function markNotificationRead($pdo, $notification_id, $user_id) {
    $sql = "UPDATE Notification SET is_read = TRUE WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$notification_id, $user_id]);
}

// ---------- Ambulance Pre-Arrival Alerts ----------

function getAvailableBedsOnly($pdo, $hospital_id) {
    // Stricter than getAvailableBedsForAssignment(): only truly free beds,
    // used when reserving a bed for an incoming ambulance (never a bed already
    // reserved for someone else).
    $sql = "SELECT * FROM Bed WHERE hospital_id = ? AND is_active = TRUE AND status = 'available' ORDER BY bed_type, id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$hospital_id]);
    return $stmt->fetchAll();
}

function insertAmbulanceAlert($pdo, $ambulance_id, $hospital_id, $sentBy, $condition, $priority, $eta, $equipmentNeeded) {
    $sql = "INSERT INTO AmbulanceAlert (ambulance_id, hospital_id, sent_by, patient_condition, priority_level, eta, equipment_needed)
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$ambulance_id, $hospital_id, $sentBy, $condition, $priority ?: null, $eta, $equipmentNeeded]);
}

function getAlertsByHospital($pdo, $hospital_id) {
    $sql = "SELECT al.*, am.plate
            FROM AmbulanceAlert AS al
            JOIN Ambulance AS am ON am.id = al.ambulance_id
            WHERE al.hospital_id = ?
            ORDER BY FIELD(al.status, 'pending', 'accepted', 'diverted', 'no_response', 'cancelled', 'arrived'), al.sent_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$hospital_id]);
    return $stmt->fetchAll();
}

function getAlertByID($pdo, $alert_id) {
    $sql = "SELECT * FROM AmbulanceAlert WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$alert_id]);
    return $stmt->fetch();
}

function getAlertsByAmbulance($pdo, $ambulance_id) {
    $sql = "SELECT al.*, h.hospital_name
            FROM AmbulanceAlert AS al
            JOIN Hospital AS h ON h.id = al.hospital_id
            WHERE al.ambulance_id = ?
            ORDER BY al.sent_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ambulance_id]);
    return $stmt->fetchAll();
}

// Accepts an alert and reserves a specific bed for it in one transaction.
function acceptAlert($pdo, $alert_id, $bed_id, $userId) {
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT status FROM Bed WHERE id = ? FOR UPDATE");
        $stmt->execute([$bed_id]);
        $bed = $stmt->fetch();
        if (!$bed || $bed['status'] !== 'available') {
            $pdo->rollBack();
            return ['error' => 'That bed is no longer available'];
        }

        $stmt2 = $pdo->prepare("UPDATE AmbulanceAlert SET status = 'accepted', responded_by = ?, responded_at = NOW(), reserved_bed_id = ? WHERE id = ? AND status = 'pending'");
        $stmt2->execute([$userId, $bed_id, $alert_id]);
        if ($stmt2->rowCount() === 0) {
            $pdo->rollBack();
            return ['error' => 'This alert was already responded to'];
        }

        $pdo->prepare("UPDATE Bed SET status = 'reserved', last_updated_at = NOW(), updated_by = ? WHERE id = ?")
            ->execute([$userId, $bed_id]);
        logBedStatusChange($pdo, $bed_id, 'available', 'reserved', $userId);

        $pdo->commit();

        $alert = getAlertByID($pdo, $alert_id);
        insertNotification($pdo, $alert['sent_by'], "Your alert was accepted. A bed has been reserved.");
        return ['success' => true];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['error' => 'Could not accept the alert'];
    }
}

function divertAlert($pdo, $alert_id, $reason, $userId) {
    $sql = "UPDATE AmbulanceAlert SET status = 'diverted', response_reason = ?, responded_by = ?, responded_at = NOW()
            WHERE id = ? AND status = 'pending'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$reason, $userId, $alert_id]);
    if ($stmt->rowCount() === 0) {
        return ['error' => 'This alert was already responded to'];
    }
    $alert = getAlertByID($pdo, $alert_id);
    insertNotification($pdo, $alert['sent_by'], "Your alert was diverted: " . $reason);
    return ['success' => true];
}

// Ambulance crew updating their own trip. Only an 'accepted' alert has an active trip to update.
function updateTripStatus($pdo, $alert_id, $ambulance_id, $newTripStatus, $userId) {
    $alert = getAlertByID($pdo, $alert_id);
    if (!$alert || $alert['ambulance_id'] != $ambulance_id || $alert['status'] !== 'accepted') {
        return ['error' => 'This trip cannot be updated'];
    }

    if ($newTripStatus === 'en_route') {
        $pdo->prepare("UPDATE Ambulance SET status = 'en_route', last_updated_at = NOW() WHERE id = ?")->execute([$ambulance_id]);
    } elseif ($newTripStatus === 'arrived') {
        $pdo->prepare("UPDATE Ambulance SET status = 'arrived', last_updated_at = NOW() WHERE id = ?")->execute([$ambulance_id]);
        $pdo->prepare("UPDATE AmbulanceAlert SET status = 'arrived' WHERE id = ?")->execute([$alert_id]);
    } elseif ($newTripStatus === 'cancelled') {
        $pdo->prepare("UPDATE Ambulance SET status = 'available', last_updated_at = NOW() WHERE id = ?")->execute([$ambulance_id]);
        $pdo->prepare("UPDATE AmbulanceAlert SET status = 'cancelled' WHERE id = ?")->execute([$alert_id]);
        if ($alert['reserved_bed_id']) {
            logBedStatusChange($pdo, $alert['reserved_bed_id'], 'reserved', 'available', $userId);
            $pdo->prepare("UPDATE Bed SET status = 'available', last_updated_at = NOW(), updated_by = ? WHERE id = ?")
                ->execute([$userId, $alert['reserved_bed_id']]);
        }
    } else {
        return ['error' => 'Unknown trip status'];
    }
    return ['success' => true];
}


// ---------- Reports ----------
// All report queries take $start and $end as "YYYY-MM-DD HH:MM:SS" strings.
// None of them select patient names or other personal details - only counts,
// durations, and statuses, per the SRS requirement that reports stay anonymous.

function getBedOccupancyReport($pdo, $hospital_id, $start, $end) {
    $sql = "SELECT b.bed_type,
                   COUNT(DISTINCT b.id) AS bed_count,
                   COALESCE(SUM(
                       GREATEST(0, TIMESTAMPDIFF(SECOND,
                           GREATEST(ba.time_occupied, ?),
                           LEAST(COALESCE(ba.time_freed, NOW()), ?)
                       ))
                   ), 0) AS occupied_seconds
            FROM Bed AS b
            LEFT JOIN BedAssignment AS ba ON ba.bed_id = b.id
                AND ba.time_occupied < ? AND (ba.time_freed IS NULL OR ba.time_freed > ?)
            WHERE b.hospital_id = ?
            GROUP BY b.bed_type";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start, $end, $end, $start, $hospital_id]);
    $rows = $stmt->fetchAll();

    $rangeSeconds = max(1, strtotime($end) - strtotime($start));
    foreach ($rows as &$row) {
        $capacitySeconds = $row['bed_count'] * $rangeSeconds;
        $row['occupancy_pct'] = $capacitySeconds > 0 ? round(($row['occupied_seconds'] / $capacitySeconds) * 100, 1) : 0;
    }
    return $rows;
}

function getBedTurnaroundReport($pdo, $hospital_id, $start, $end) {
    // "Turnaround" = time from a bed entering Cleaning to it next becoming Available,
    // read from consecutive rows in BedStatusLog for the same bed.
    $sql = "WITH ordered AS (
                SELECT bsl.bed_id, bsl.new_status, bsl.changed_at,
                       LEAD(bsl.new_status) OVER (PARTITION BY bsl.bed_id ORDER BY bsl.changed_at, bsl.id) AS next_status,
                       LEAD(bsl.changed_at) OVER (PARTITION BY bsl.bed_id ORDER BY bsl.changed_at, bsl.id) AS next_changed_at
                FROM BedStatusLog AS bsl
                JOIN Bed AS b ON b.id = bsl.bed_id
                WHERE b.hospital_id = ?
            )
            SELECT COUNT(*) AS sample_count, AVG(TIMESTAMPDIFF(MINUTE, changed_at, next_changed_at)) AS avg_minutes
            FROM ordered
            WHERE new_status = 'cleaning' AND next_status = 'available' AND next_changed_at BETWEEN ? AND ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$hospital_id, $start, $end]);
    return $stmt->fetch();
}

function getAlertCountsReport($pdo, $hospital_id, $start, $end) {
    // $hospital_id = null gives the platform-wide count across every hospital.
    if ($hospital_id === null) {
        $sql = "SELECT status, COUNT(*) AS c FROM AmbulanceAlert WHERE sent_at BETWEEN ? AND ? GROUP BY status";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$start, $end]);
    } else {
        $sql = "SELECT status, COUNT(*) AS c FROM AmbulanceAlert WHERE hospital_id = ? AND sent_at BETWEEN ? AND ? GROUP BY status";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$hospital_id, $start, $end]);
    }
    $counts = ['pending' => 0, 'accepted' => 0, 'diverted' => 0, 'no_response' => 0, 'cancelled' => 0, 'arrived' => 0];
    foreach ($stmt->fetchAll() as $row) {
        $counts[$row['status']] = (int) $row['c'];
    }
    return $counts;
}

function getEquipmentDowntimeReport($pdo, $hospital_id, $start, $end) {
    $sql = "WITH ordered AS (
                SELECT esl.equipment_id, esl.new_status, esl.changed_at,
                       LEAD(esl.changed_at) OVER (PARTITION BY esl.equipment_id ORDER BY esl.changed_at, esl.id) AS next_changed_at
                FROM EquipmentStatusLog AS esl
                JOIN Equipment AS e ON e.id = esl.equipment_id
                WHERE e.hospital_id = ?
            )
            SELECT o.equipment_id, e.equipment_name,
                   SUM(TIMESTAMPDIFF(MINUTE, o.changed_at, COALESCE(o.next_changed_at, NOW()))) AS downtime_minutes
            FROM ordered AS o
            JOIN Equipment AS e ON e.id = o.equipment_id
            WHERE o.new_status = 'out_of_service' AND o.changed_at BETWEEN ? AND ?
            GROUP BY o.equipment_id, e.equipment_name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$hospital_id, $start, $end]);
    return $stmt->fetchAll();
}

function getActiveHospitalCount($pdo) {
    $sql = "SELECT COUNT(*) AS c FROM Hospital WHERE is_suspended = FALSE";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return (int) $stmt->fetch()['c'];
}

function getHospitalUpdateActivity($pdo, $start, $end) {
    // Proxy for "how often a hospital updates its data": count of bed and
    // equipment status changes logged for that hospital in the date range.
    $sql = "SELECT h.id, h.hospital_name,
                   (SELECT COUNT(*) FROM BedStatusLog bsl JOIN Bed b ON b.id = bsl.bed_id WHERE b.hospital_id = h.id AND bsl.changed_at BETWEEN ? AND ?)
                 + (SELECT COUNT(*) FROM EquipmentStatusLog esl JOIN Equipment e ON e.id = esl.equipment_id WHERE e.hospital_id = h.id AND esl.changed_at BETWEEN ? AND ?)
                   AS update_count
            FROM Hospital AS h
            WHERE h.is_suspended = FALSE
            ORDER BY h.hospital_name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start, $end, $start, $end]);
    return $stmt->fetchAll();
}