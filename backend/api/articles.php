<?php
// backend/api/articles.php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
$method = $_SERVER['REQUEST_METHOD'];
$pdo = getPDO();
if ($method === 'GET') {
    $stmt = $pdo->query('SELECT a.*, u.username FROM articles a JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC');
    $articles = $stmt->fetchAll();
    jsonResponse(['articles'=>$articles]);
}
if ($method === 'POST') {
    requirePost();
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $csrf = $data['csrf'] ?? '';
    if (!verifyCsrfToken($csrf)) jsonResponse(['error'=>'Invalid CSRF'], 400);
    requireAuth();
    $title = trim($data['title'] ?? '');
    $content = trim($data['content'] ?? '');
    if (!$title || !$content) jsonResponse(['error'=>'Missing fields'], 400);
    $stmt = $pdo->prepare('INSERT INTO articles (user_id, title, content) VALUES (?, ?, ?)');
    $stmt->execute([$_SESSION['user_id'], $title, $content]);
    jsonResponse(['success'=>true, 'article_id' => $pdo->lastInsertId()]);
}   