<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/dbConfig.php';
require_once __DIR__ . '/models.php';

// ---------- One-time setup: create the first system admin ----------

if (isset($_POST['setupAdminBtn'])) {
    if (countSystemAdmins($pdo) > 0) {
        $_SESSION['message'] = "Setup has already been completed.";
        header("Location: ../login.php");
        exit;
    }

    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];

    if ($firstName === '' || $lastName === '' || $email === '' || $password === '') {
        $_SESSION['message'] = "Make sure that no fields are empty";
    } elseif (strlen($password) < 8 || !preg_match('/[0-9]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)) {
        $_SESSION['message'] = "Password must be at least 8 characters and contain a number, an uppercase letter, and a lowercase letter";
    } elseif ($password !== $confirmPassword) {
        $_SESSION['message'] = "Passwords do not match";
    } elseif (getUserByEmail($pdo, $email)) {
        $_SESSION['message'] = "That email is already registered";
    } elseif (insertSystemAdmin($pdo, $firstName, $lastName, $email, $password)) {
        $_SESSION['message'] = "System administrator account created. You can now log in.";
        header("Location: ../login.php");
        exit;
    } else {
        $_SESSION['message'] = "Account creation failed";
    }
    header("Location: ../setupAdmin.php");
    exit;
}

// ---------- Login (shared by every role) ----------

if (isset($_POST['loginBtn'])) {
    $user = getUserByEmail($pdo, trim($_POST['email']));

    if (!$user || !password_verify($_POST['password'], $user['password_hash'])) {
        $_SESSION['message'] = "Invalid email or password";
        header("Location: ../login.php");
        exit;
    }

    if ($user['status'] !== 'active') {
        $_SESSION['message'] = "This account has been suspended";
        header("Location: ../login.php");
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['hospital_id'] = $user['hospital_id'];
    $_SESSION['ambulance_id'] = $user['ambulance_id'];

    header("Location: ../" . dashboardForRole($user['role']));
    exit;
}

// ---------- Everything below requires a logged-in System Administrator ----------

if (isset($_POST['registerHospitalBtn']) || isset($_POST['suspendHospitalBtn']) || isset($_POST['reactivateHospitalBtn'])
    || isset($_POST['registerAmbulanceBtn']) || isset($_POST['createCrewBtn'])) {
    requireRole('system_admin', '../login.php');
    $currentUserId = $_SESSION['user_id'];
}

// A password used to create someone else's account; same rule as the person's own password.
function passwordIsStrongEnough($password) {
    return strlen($password) >= 8
        && preg_match('/[0-9]/', $password)
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password);
}

if (isset($_POST['registerHospitalBtn'])) {
    $name = trim($_POST['hospital_name']);
    $address = trim($_POST['address']);
    $lat = trim($_POST['latitude']);
    $long = trim($_POST['longitude']);
    $contact = trim($_POST['contact_number']);
    $hospEmail = trim($_POST['hospital_email']);

    $adminFirst = trim($_POST['admin_first_name']);
    $adminLast = trim($_POST['admin_last_name']);
    $adminEmail = trim($_POST['admin_email']);
    $adminPassword = $_POST['admin_password'];
    $adminConfirm = $_POST['admin_confirm_password'];

    if ($name === '' || $address === '' || $lat === '' || $long === '' || $adminFirst === '' || $adminLast === '' || $adminEmail === '' || $adminPassword === '') {
        $_SESSION['message'] = "Make sure that no required fields are empty";
    } elseif (!passwordIsStrongEnough($adminPassword)) {
        $_SESSION['message'] = "Admin password must be at least 8 characters and contain a number, an uppercase letter, and a lowercase letter";
    } elseif ($adminPassword !== $adminConfirm) {
        $_SESSION['message'] = "Admin passwords do not match";
    } elseif (getUserByEmail($pdo, $adminEmail)) {
        $_SESSION['message'] = "That admin email is already registered";
    } else {
        $pdo->beginTransaction();
        try {
            $hospitalId = insertHospital($pdo, $name, $address, $lat, $long, $contact, $hospEmail);
            $adminId = insertHospitalAdmin($pdo, $hospitalId, $adminFirst, $adminLast, $adminEmail, $adminPassword, $currentUserId);
            logAccountAction($pdo, $adminId, 'created', $currentUserId);
            $pdo->commit();
            $_SESSION['message'] = "Hospital registered and its administrator account was created.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['message'] = "Registration failed";
        }
    }
    header("Location: ../addHospital.php");
    exit;
}

if (isset($_POST['suspendHospitalBtn'])) {
    setHospitalSuspended($pdo, $_POST['hospital_id'], true);
    header("Location: ../manageHospitals.php");
    exit;
}

if (isset($_POST['reactivateHospitalBtn'])) {
    setHospitalSuspended($pdo, $_POST['hospital_id'], false);
    header("Location: ../manageHospitals.php");
    exit;
}

if (isset($_POST['registerAmbulanceBtn'])) {
    $plate = trim($_POST['plate']);
    if ($plate === '') {
        $_SESSION['message'] = "Plate number is required";
    } else {
        insertAmbulance($pdo, $plate);
        $_SESSION['message'] = "Ambulance registered.";
    }
    header("Location: ../manageAmbulances.php");
    exit;
}

// ---------- Everything below requires a logged-in Hospital Administrator,
// and only ever touches their own hospital (from the session, never from the form) ----------

$hospitalAdminActions = ['addDoctorBtn', 'addNurseBtn', 'editStaffBtn', 'suspendStaffBtn', 'reactivateStaffBtn',
    'addBedBtn', 'editBedBtn', 'deactivateBedBtn', 'reactivateBedBtn',
    'addEquipmentBtn', 'editEquipmentBtn', 'updateHospitalDetailsBtn', 'updateERStatusBtn'];
foreach ($hospitalAdminActions as $actionName) {
    if (isset($_POST[$actionName])) {
        requireRole('hospital_admin', '../login.php');
        $myHospitalId = $_SESSION['hospital_id'];
        $myUserId = $_SESSION['user_id'];
        break;
    }
}

if (isset($_POST['addDoctorBtn']) || isset($_POST['addNurseBtn'])) {
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];

    if ($firstName === '' || $lastName === '' || $email === '' || $password === '') {
        $_SESSION['message'] = "Make sure that no fields are empty";
    } elseif (!passwordIsStrongEnough($password)) {
        $_SESSION['message'] = "Password must be at least 8 characters and contain a number, an uppercase letter, and a lowercase letter";
    } elseif ($password !== $confirmPassword) {
        $_SESSION['message'] = "Passwords do not match";
    } elseif (getUserByEmail($pdo, $email)) {
        $_SESSION['message'] = "That email is already registered";
    } else {
        if (isset($_POST['addDoctorBtn'])) {
            $newId = insertDoctor($pdo, $myHospitalId, $firstName, $lastName, $email, $password,
                trim($_POST['specialty']), trim($_POST['contact_number']), $myUserId);
        } else {
            $newId = insertNurse($pdo, $myHospitalId, $firstName, $lastName, $email, $password,
                trim($_POST['time_in']), trim($_POST['time_out']), $myUserId);
        }
        if ($newId) {
            logAccountAction($pdo, $newId, 'created', $myUserId);
            $_SESSION['message'] = "Account created.";
        } else {
            $_SESSION['message'] = "Account creation failed";
        }
    }
    header("Location: ../manageStaff.php");
    exit;
}

if (isset($_POST['editStaffBtn'])) {
    $staff = getStaffByID($pdo, $_POST['user_id']);
    if (!$staff || $staff['hospital_id'] != $myHospitalId) {
        $_SESSION['message'] = "Staff member not found";
        header("Location: ../manageStaff.php");
        exit;
    }
    updateStaffBasicInfo($pdo, $staff['user_id'], trim($_POST['first_name']), trim($_POST['last_name']), trim($_POST['email']));
    if ($staff['role'] === 'doctor') {
        updateDoctorDetails($pdo, $staff['user_id'], trim($_POST['specialty']), trim($_POST['contact_number']));
    } else {
        updateNurseDetails($pdo, $staff['user_id'], trim($_POST['time_in']), trim($_POST['time_out']));
    }
    logAccountAction($pdo, $staff['user_id'], 'updated', $myUserId);
    $_SESSION['message'] = "Staff details updated.";
    header("Location: ../manageStaff.php");
    exit;
}

if (isset($_POST['suspendStaffBtn']) || isset($_POST['reactivateStaffBtn'])) {
    $staff = getStaffByID($pdo, $_POST['user_id']);
    if (!$staff || $staff['hospital_id'] != $myHospitalId) {
        $_SESSION['message'] = "Staff member not found";
        header("Location: ../manageStaff.php");
        exit;
    }
    if (isset($_POST['suspendStaffBtn'])) {
        setUserStatus($pdo, $staff['user_id'], 'suspended');
        logAccountAction($pdo, $staff['user_id'], 'suspended', $myUserId);
    } else {
        setUserStatus($pdo, $staff['user_id'], 'active');
        logAccountAction($pdo, $staff['user_id'], 'reactivated', $myUserId);
    }
    header("Location: ../manageStaff.php");
    exit;
}

if (isset($_POST['addBedBtn'])) {
    insertBed($pdo, $myHospitalId, $_POST['bed_type'], $myUserId);
    touchHospitalUpdated($pdo, $myHospitalId);
    header("Location: ../manageBeds.php");
    exit;
}

if (isset($_POST['editBedBtn'])) {
    $bed = getBedByID($pdo, $_POST['bed_id']);
    if (!$bed || $bed['hospital_id'] != $myHospitalId) {
        $_SESSION['message'] = "Bed not found";
        header("Location: ../manageBeds.php");
        exit;
    }
    updateBedType($pdo, $bed['id'], $_POST['bed_type'], $myUserId);
    touchHospitalUpdated($pdo, $myHospitalId);
    header("Location: ../manageBeds.php");
    exit;
}

if (isset($_POST['deactivateBedBtn']) || isset($_POST['reactivateBedBtn'])) {
    $bed = getBedByID($pdo, $_POST['bed_id']);
    if (!$bed || $bed['hospital_id'] != $myHospitalId) {
        $_SESSION['message'] = "Bed not found";
        header("Location: ../manageBeds.php");
        exit;
    }
    setBedActive($pdo, $bed['id'], isset($_POST['reactivateBedBtn']), $myUserId);
    touchHospitalUpdated($pdo, $myHospitalId);
    header("Location: ../manageBeds.php");
    exit;
}

if (isset($_POST['addEquipmentBtn'])) {
    $name = trim($_POST['equipment_name']);
    $type = trim($_POST['equipment_type']);
    $location = trim($_POST['location']);
    if ($name === '' || $type === '') {
        $_SESSION['message'] = "Equipment name and type are required";
    } else {
        insertEquipment($pdo, $myHospitalId, $name, $type, $location, $myUserId);
        touchHospitalUpdated($pdo, $myHospitalId);
    }
    header("Location: ../manageEquipment.php");
    exit;
}

if (isset($_POST['editEquipmentBtn'])) {
    $equipment = getEquipmentByID($pdo, $_POST['equipment_id']);
    if (!$equipment || $equipment['hospital_id'] != $myHospitalId) {
        $_SESSION['message'] = "Equipment not found";
        header("Location: ../manageEquipment.php");
        exit;
    }
    updateEquipmentDetails($pdo, $equipment['id'], trim($_POST['equipment_name']), trim($_POST['equipment_type']),
        trim($_POST['location']), $myUserId);
    touchHospitalUpdated($pdo, $myHospitalId);
    header("Location: ../manageEquipment.php");
    exit;
}

if (isset($_POST['updateHospitalDetailsBtn'])) {
    updateHospitalDetails($pdo, $myHospitalId, trim($_POST['address']), trim($_POST['contact_number']), trim($_POST['hospital_email']));
    $_SESSION['message'] = "Hospital details updated.";
    header("Location: ../hospitalDetails.php");
    exit;
}

if (isset($_POST['updateERStatusBtn'])) {
    updateHospitalERStatus($pdo, $myHospitalId, $_POST['er_status']);
    $_SESSION['message'] = "ER status updated.";
    header("Location: ../hospitalDetails.php");
    exit;
}

// ---------- ER Nurse / ER Doctor: patient intake, bed assignment, bed & equipment status ----------

$erSharedActions = ['registerPatientBtn', 'setPriorityBtn', 'assignBedBtn', 'setBedStatusBtn', 'setEquipmentStatusBtn'];
foreach ($erSharedActions as $actionName) {
    if (isset($_POST[$actionName])) {
        requireRole(['doctor', 'nurse'], '../login.php');
        $myHospitalId = $_SESSION['hospital_id'];
        $myUserId = $_SESSION['user_id'];
        break;
    }
}
if (isset($_POST['dischargeTransferBtn'])) {
    requireRole('doctor', '../login.php');
    $myHospitalId = $_SESSION['hospital_id'];
    $myUserId = $_SESSION['user_id'];
}

if (isset($_POST['registerPatientBtn'])) {
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $age = trim($_POST['age']);
    $sex = trim($_POST['sex']);
    $phone = trim($_POST['phone_number']);
    $complaint = trim($_POST['main_complaint']);
    $arrivalMode = $_POST['arrival_mode'];

    if ($firstName === '' || $lastName === '' || $complaint === '') {
        $_SESSION['message'] = "First name, last name, and main complaint are required";
    } else {
        insertPatient($pdo, $myHospitalId, $firstName, $lastName, $age, $sex, $phone, $complaint, $arrivalMode, $myUserId);
        $_SESSION['message'] = "Patient registered.";
    }
    header("Location: ../patients.php");
    exit;
}

if (isset($_POST['setPriorityBtn'])) {
    $patient = getPatientByID($pdo, $_POST['patient_id']);
    if (!$patient || $patient['hospital_id'] != $myHospitalId) {
        $_SESSION['message'] = "Patient not found";
    } else {
        updatePatientPriority($pdo, $patient['id'], $_POST['priority_level']);
        $_SESSION['message'] = "Priority updated.";
    }
    header("Location: ../patients.php");
    exit;
}

if (isset($_POST['assignBedBtn'])) {
    $patient = getPatientByID($pdo, $_POST['patient_id']);
    $bed = getBedByID($pdo, $_POST['bed_id']);
    if (!$patient || $patient['hospital_id'] != $myHospitalId || !$bed || $bed['hospital_id'] != $myHospitalId) {
        $_SESSION['message'] = "Patient or bed not found";
    } else {
        $result = assignPatientToBed($pdo, $bed['id'], $patient['id'], $myUserId);
        if (isset($result['error'])) {
            $_SESSION['message'] = $result['error'];
        } else {
            touchHospitalUpdated($pdo, $myHospitalId);
            $_SESSION['message'] = "Patient assigned to bed #" . $bed['id'] . ".";
        }
    }
    header("Location: ../patients.php");
    exit;
}

if (isset($_POST['dischargeTransferBtn'])) {
    $patient = getPatientByID($pdo, $_POST['patient_id']);
    if (!$patient || $patient['hospital_id'] != $myHospitalId) {
        $_SESSION['message'] = "Patient not found";
    } else {
        $newStatus = $_POST['new_status'] === 'transferred' ? 'transferred' : 'discharged';
        $result = freePatientBed($pdo, $patient['id'], $newStatus, $myUserId);
        if (isset($result['error'])) {
            $_SESSION['message'] = $result['error'];
        } else {
            touchHospitalUpdated($pdo, $myHospitalId);
            $_SESSION['message'] = "Patient marked as " . $newStatus . ", bed sent to Cleaning.";
        }
    }
    header("Location: ../patients.php");
    exit;
}

if (isset($_POST['setBedStatusBtn'])) {
    $bed = getBedByID($pdo, $_POST['bed_id']);
    if (!$bed || $bed['hospital_id'] != $myHospitalId) {
        $_SESSION['message'] = "Bed not found";
    } else {
        setBedStatusDirect($pdo, $bed['id'], $_POST['status'], $myUserId);
        touchHospitalUpdated($pdo, $myHospitalId);
        $_SESSION['message'] = "Bed status updated.";
    }
    header("Location: ../bedStatus.php");
    exit;
}

if (isset($_POST['setEquipmentStatusBtn'])) {
    $equipment = getEquipmentByID($pdo, $_POST['equipment_id']);
    if (!$equipment || $equipment['hospital_id'] != $myHospitalId) {
        $_SESSION['message'] = "Equipment not found";
    } else {
        setEquipmentStatus($pdo, $equipment['id'], $_POST['status'], $myUserId);
        touchHospitalUpdated($pdo, $myHospitalId);
        $_SESSION['message'] = "Equipment status updated.";
    }
    header("Location: ../equipmentStatus.php");
    exit;
}

// ---------- Ambulance Pre-Arrival Alerts ----------

if (isset($_POST['sendAlertBtn'])) {
    requireRole('ambulance_crew', '../login.php');
    $hospital_id = $_POST['hospital_id'];
    $condition = trim($_POST['patient_condition']);
    $priority = $_POST['priority_level'];
    $etaRaw = $_POST['eta']; // "YYYY-MM-DDTHH:MM" from a datetime-local input
    $equipmentNeeded = trim($_POST['equipment_needed']);

    if ($condition === '' || $etaRaw === '') {
        $_SESSION['message'] = "Patient condition and ETA are required";
    } else {
        $eta = str_replace('T', ' ', $etaRaw) . ':00';
        insertAmbulanceAlert($pdo, $_SESSION['ambulance_id'], $hospital_id, $_SESSION['user_id'], $condition, $priority, $eta, $equipmentNeeded);
        $_SESSION['message'] = "Alert sent.";
    }
    header("Location: ../myAlerts.php");
    exit;
}

if (isset($_POST['tripStatusBtn'])) {
    requireRole('ambulance_crew', '../login.php');
    $result = updateTripStatus($pdo, $_POST['alert_id'], $_SESSION['ambulance_id'], $_POST['trip_status'], $_SESSION['user_id']);
    $_SESSION['message'] = $result['error'] ?? 'Trip status updated.';
    header("Location: ../myAlerts.php");
    exit;
}

if (isset($_POST['acceptAlertBtn']) || isset($_POST['divertAlertBtn'])) {
    requireRole(['doctor', 'nurse'], '../login.php');
    $alert = getAlertByID($pdo, $_POST['alert_id']);
    if (!$alert || $alert['hospital_id'] != $_SESSION['hospital_id']) {
        $_SESSION['message'] = "Alert not found";
        header("Location: ../ambulanceAlerts.php");
        exit;
    }
    if (isset($_POST['acceptAlertBtn'])) {
        $result = acceptAlert($pdo, $alert['id'], $_POST['bed_id'], $_SESSION['user_id']);
    } else {
        $result = divertAlert($pdo, $alert['id'], trim($_POST['response_reason']), $_SESSION['user_id']);
    }
    if (isset($result['error'])) {
        $_SESSION['message'] = $result['error'];
    } else {
        touchHospitalUpdated($pdo, $_SESSION['hospital_id']);
        $_SESSION['message'] = "Alert updated.";
    }
    header("Location: ../ambulanceAlerts.php");
    exit;
}

if (isset($_POST['markNotificationReadBtn'])) {
    requireLogin('../login.php');
    markNotificationRead($pdo, $_POST['notification_id'], $_SESSION['user_id']);
    header("Location: ../notifications.php");
    exit;
}

if (isset($_POST['createCrewBtn'])) {
    $ambulance_id = $_POST['ambulance_id'];
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];

    if ($firstName === '' || $lastName === '' || $email === '' || $password === '') {
        $_SESSION['message'] = "Make sure that no fields are empty";
    } elseif (!passwordIsStrongEnough($password)) {
        $_SESSION['message'] = "Password must be at least 8 characters and contain a number, an uppercase letter, and a lowercase letter";
    } elseif ($password !== $confirmPassword) {
        $_SESSION['message'] = "Passwords do not match";
    } elseif (getUserByEmail($pdo, $email)) {
        $_SESSION['message'] = "That email is already registered";
    } else {
        $crewId = insertAmbulanceCrew($pdo, $ambulance_id, $firstName, $lastName, $email, $password, $currentUserId);
        logAccountAction($pdo, $crewId, 'created', $currentUserId);
        $_SESSION['message'] = "Ambulance crew account created.";
    }
    header("Location: ../manageAmbulances.php");
    exit;
}