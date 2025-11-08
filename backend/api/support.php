<?php
// backend/api/support.php

//  AJOUT DES HEADERS CORS (TRÈS IMPORTANT)
header('Access-Control-Allow-Origin: http://localhost');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

// Gérer les requêtes OPTIONS (preflight CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

//  Démarrer la session
session_start();

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getPDO();

if ($method === 'POST') {
    requirePost();
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $csrf = $data['csrf'] ?? '';
    
    if (!verifyCsrfToken($csrf)) {
        jsonResponse(['error' => 'Invalid CSRF token'], 400);
    }
    
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $message = trim($data['message'] ?? '');
    
    if (!$name || !$email || !$message) {
        jsonResponse(['error' => 'Missing fields'], 400);
    }
    
    // Validation email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['error' => 'Invalid email format'], 400);
    }
    
    try {
        $stmt = $pdo->prepare('INSERT INTO support_messages (name, email, message, ip) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, $message, $_SERVER['REMOTE_ADDR'] ?? null]);
        jsonResponse(['success' => true, 'message' => 'Support message sent successfully']);
    } catch (PDOException $e) {
        error_log("Support message error: " . $e->getMessage());
        jsonResponse(['error' => 'Database error'], 500);
    }
}

if ($method === 'GET') {
    // Liste des messages de support (admin uniquement)
    if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        jsonResponse(['error' => 'Forbidden - Admin only'], 403);
    }
    
    try {
        $stmt = $pdo->query('SELECT * FROM support_messages ORDER BY created_at DESC');
        $msgs = $stmt->fetchAll();
        jsonResponse(['messages' => $msgs]);
    } catch (PDOException $e) {
        error_log("Support messages retrieval error: " . $e->getMessage());
        jsonResponse(['error' => 'Database error'], 500);
    }
}

// Si aucune méthode valide
jsonResponse(['error' => 'Method not allowed'], 405);