<?php
require_once 'config/config.php';

header('Content-Type: application/json');

echo json_encode([
    'session_status' => session_status(),
    'session_id' => session_id(),
    'is_logged_in' => isLoggedIn(),
    'session_data' => $_SESSION,
    'cookie_data' => $_COOKIE
]);
