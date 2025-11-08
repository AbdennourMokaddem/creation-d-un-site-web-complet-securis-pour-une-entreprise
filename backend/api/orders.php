<?php
// backend/api/orders.php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
$method = $_SERVER['REQUEST_METHOD'];
$pdo = getPDO();
if ($method === 'POST') {
    requirePost();
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $csrf = $data['csrf'] ?? '';
    if (!verifyCsrfToken($csrf)) jsonResponse(['error'=>'Invalid CSRF'], 400);
    requireAuth();
    $user_id = $_SESSION['user_id'];
    $items = $data['items'] ?? null;
    $total = $data['total'] ?? 0;
    if (!$items) jsonResponse(['error'=>'No items provided'], 400);
    $stmt = $pdo->prepare('INSERT INTO orders (user_id, items_json, total_amount) VALUES (?, ?, ?)');
    $stmt->execute([$user_id, json_encode($items, JSON_UNESCAPED_UNICODE), $total]);
    jsonResponse(['success'=>true, 'order_id' => $pdo->lastInsertId()]);
}
if ($method === 'GET') {
    // optionally ?id= for single order
    requireAuth();
    $user_id = $_SESSION['user_id'];
    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
    if ($id) {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $user_id]);
        $order = $stmt->fetch();
        if (!$order) jsonResponse(['error'=>'Not found'], 404);
        jsonResponse(['order'=>$order]);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute([$user_id]);
        $orders = $stmt->fetchAll();
        jsonResponse(['orders'=>$orders]);
    }
}
