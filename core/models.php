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