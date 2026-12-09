<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Call at the top of any page that only logged-in users may see.
function requireLogin($loginPath = 'login.php') {
    if (!isLoggedIn()) {
        header("Location: " . $loginPath);
        exit;
    }
}

// Call at the top of a role-specific page. Accepts one role string or an array of them.
function requireRole($roles, $redirectPath = 'login.php') {
    requireLogin($redirectPath);
    if (!in_array($_SESSION['role'], (array)$roles, true)) {
        header("Location: " . $redirectPath);
        exit;
    }
}

// Where each role lands right after logging in.
function dashboardForRole($role) {
    $map = [
        'system_admin'   => 'dashboardSystemAdmin.php',
        'hospital_admin' => 'dashboardHospitalAdmin.php',
        'doctor'         => 'dashboardDoctor.php',
        'nurse'          => 'dashboardNurse.php',
        'ambulance_crew' => 'dashboardAmbulance.php',
    ];
    return $map[$role] ?? 'index.php';
}

function flashMessage() {
    if (isset($_SESSION['message'])) {
        echo '<p>' . htmlspecialchars($_SESSION['message']) . '</p>';
        unset($_SESSION['message']);
    }
}