<?php
session_start();

date_default_timezone_set('Europe/Paris');

define('SITE_NAME', 'Medical Distribution - Gestion de Productivité');
define('BASE_URL', 'http://localhost/Medicale/');

define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5242880);

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function hasPermission($permission) {
    if (!isset($_SESSION['role'])) {
        return false;
    }
    
    $permissions = [
        'administrateur' => ['all'],
        'responsable' => ['view_all', 'manage_team', 'view_reports'],
        'employe' => ['view_own', 'update_own']
    ];
    
    $userRole = $_SESSION['role'];
    
    if (in_array('all', $permissions[$userRole])) {
        return true;
    }
    
    return in_array($permission, $permissions[$userRole]);
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function redirect($url) {
    header('Location: ' . BASE_URL . $url);
    exit();
}

function setFlashMessage($message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'];
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        return ['message' => $message, 'type' => $type];
    }
    return null;
}
?>
