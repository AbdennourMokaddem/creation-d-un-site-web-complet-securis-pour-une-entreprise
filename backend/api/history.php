<?php
// backend/api/history.php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
requireAuth();
$pdo = getPDO();
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();
jsonResponse(['orders'=>$orders]);




