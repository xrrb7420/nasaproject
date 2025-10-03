<?php
// history.php — List user history (search/view) for logged-in users

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';

ensure_session();

function require_auth_hist(): int { if (!isset($_SESSION['user_id'])) { json_response(['error'=>'Unauthorized'], 401); exit; } return (int)$_SESSION['user_id']; }

try {
    $pdo = get_pdo();
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method !== 'GET') return json_response(['error'=>'Method Not Allowed'], 405);
    $uid = require_auth_hist();
    $stmt = $pdo->prepare('SELECT id, action, payload, created_at FROM history WHERE user_id=? ORDER BY created_at DESC LIMIT 100');
    $stmt->execute([$uid]);
    return json_response(['items'=>$stmt->fetchAll()], 200);
} catch (Throwable $e) {
    app_log('history error: '.$e->getMessage());
    json_response(['error'=>'Server error'], 500);
}

?>









