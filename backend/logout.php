<?php
// backend/api/logout.php

// ✅ Headers CORS
header('Access-Control-Allow-Origin: http://localhost');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

// Gérer les requêtes OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

session_start();

require_once __DIR__ . '/../helpers.php';

requirePost();

$data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$csrf = $data['csrf'] ?? '';

if (!verifyCsrfToken($csrf)) {
    jsonResponse(['error' => 'Invalid CSRF token'], 400);
}

// Détruire la session
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

jsonResponse(['success' => true, 'message' => 'Logged out successfully']);