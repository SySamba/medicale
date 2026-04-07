<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');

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

function requireLoginAPI() {
    if (!isLoggedIn()) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Non authentifié', 'redirect' => BASE_URL . 'login.php']);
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
        'administrateur' => [
            'all',
            'manage_users',
            'view_all_tasks',
            'create_tasks',
            'edit_all_tasks',
            'delete_tasks',
            'view_all_meetings',
            'create_meetings',
            'edit_meetings',
            'delete_meetings',
            'view_all_absences',
            'manage_absences',
            'view_reports',
            'view_performance',
            'manage_formations',
            'view_all_discussions'
        ],
        'responsable' => [
            'view_all_tasks',
            'create_tasks',
            'edit_all_tasks',
            'view_all_meetings',
            'create_meetings',
            'edit_meetings',
            'view_all_absences',
            'manage_absences',
            'view_reports',
            'view_performance',
            'view_discussions',
            'create_discussions',
            'view_all_discussions'
        ],
        'employe' => [
            'view_own_tasks',
            'update_own_tasks',
            'view_formations',
            'view_discussions',
            'create_discussions'
        ]
    ];
    
    $userRole = $_SESSION['role'];
    
    if (!isset($permissions[$userRole])) {
        return false;
    }
    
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
