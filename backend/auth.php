<?php
// backend/auth.php
header('Access-Control-Allow-Origin: http://localhost');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

// Gérer les requêtes OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
$action = $_GET['action'] ?? '';
if ($action === 'csrf') {
    jsonResponse(['csrf' => generateCsrfToken()]);
}
if ($action === 'register') {
    requirePost();
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $username = trim($data['username'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $csrf = $data['csrf'] ?? '';
    if (!verifyCsrfToken($csrf)) jsonResponse(['error' => 'Invalid CSRF'], 400);
    if (!$username || !$email || !$password) jsonResponse(['error' => 'Missing fields'], 400);
    $pdo = getPDO();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$username, $email, $hash, 'user']);
        jsonResponse(['success' => true]);
    } catch (PDOException $e) {
        if ($e->errorInfo[1] ?? null === 1062) {
            jsonResponse(['error' => 'User already exists'], 409);
        }
        jsonResponse(['error' => 'Database error', 'details' => $e->getMessage()], 500);
    }
}
if ($action === 'login') {
    requirePost();
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $csrf = $data['csrf'] ?? '';
    if (!verifyCsrfToken($csrf)) jsonResponse(['error' => 'Invalid CSRF'], 400);
    if (!$email || !$password) jsonResponse(['error' => 'Missing fields'], 400);
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT id, password_hash, username, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        jsonResponse(['success' => true, 'username' => $user['username'], 'role' => $user['role']]);
    } else {
        jsonResponse(['error' => 'Invalid credentials'], 401);
    }
}
