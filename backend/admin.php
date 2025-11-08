<?php
// backend/admin.php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
requireAuth();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    jsonResponse(['error' => 'Forbidden'], 403);
}
// For now, a simple admin info endpoint
$pdo = getPDO();
$users = $pdo->query('SELECT id, username, email, created_at, role FROM users ORDER BY created_at DESC')->fetchAll();
jsonResponse(['users' => $users]);
