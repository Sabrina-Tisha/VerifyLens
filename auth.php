<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: /verifylens/login.php');
    exit;
}

$role = $_SESSION['role'] ?? 'user';
if (!in_array($role, ['reviewer', 'admin'], true)) {
    http_response_code(403);
    die('Access denied. Reviewer or Admin privileges required.');
}