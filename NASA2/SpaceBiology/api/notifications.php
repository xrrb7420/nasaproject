<?php
// notifications.php — List and mark-as-read notifications for user

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';

ensure_session();

function require_auth_notif(): int { if (!isset($_SESSION['user_id'])) { json_response(['error'=>'Unauthorized'], 401); exit; } return (int)$_SESSION['user_id']; }

try {
    $pdo = get_pdo();
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method === 'GET') {
        $uid = require_auth_notif();
        $stmt = $pdo->prepare('SELECT id, title, body, is_read, created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50');
        $stmt->execute([$uid]);
        return json_response(['items'=>$stmt->fetchAll()], 200);
    }
    if ($method === 'POST') {
        $uid = require_auth_notif();
        $data = get_json_input();
        $id = intval_safe($data['id'] ?? 0, 0);
        if ($id<=0) return json_response(['error'=>'Invalid id'], 422);
        $stmt = $pdo->prepare('UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?');
        $stmt->execute([$id,$uid]);
        return json_response(['message'=>'updated'], 200);
    }
    json_response(['error'=>'Method Not Allowed'], 405);
} catch (Throwable $e) {
    app_log('notifications error: '.$e->getMessage());
    json_response(['error'=>'Server error'], 500);
}

?>






