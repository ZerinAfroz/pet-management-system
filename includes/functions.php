<?php

function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function validatePetInput($data) {
    $errors = [];
    if (empty($data['PetID'])) $errors['PetID'] = 'Pet ID is required';
    if (empty($data['PetName'])) $errors['PetName'] = 'Pet name is required';
    if (empty($data['Age']) || !is_numeric($data['Age']) || $data['Age'] < 0) $errors['Age'] = 'Valid age is required';
    if (empty($data['Breed'])) $errors['Breed'] = 'Breed is required';
    if (empty($data['Status']) || !in_array($data['Status'], ['available', 'adopted'])) $errors['Status'] = 'Valid status is required';
    return $errors;
}

function validateAppointmentInput($data) {
    $errors = [];
    if (empty($data['AppointmentID'])) $errors['AppointmentID'] = 'Appointment ID is required';
    if (empty($data['PetID'])) $errors['PetID'] = 'Pet ID is required';
    if (empty($data['DoctorID'])) $errors['DoctorID'] = 'Doctor ID is required';
    if (empty($data['Date'])) $errors['Date'] = 'Date is required';
    if (empty($data['Reason'])) $errors['Reason'] = 'Reason is required';
    return $errors;
}
?>
