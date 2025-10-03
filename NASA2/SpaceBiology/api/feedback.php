<?php
// feedback.php — Submit and list feedback
// POST { message } → stores user feedback (user optional)
// GET (optional) → list latest feedback (for demo/testing)

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';

ensure_session();

try {
    $pdo = get_pdo();
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if ($method === 'POST') {
        $data = get_json_input();
        if (empty($data)) { $data = $_POST; }
        $msg = trim((string)($data['message'] ?? ''));
        if ($msg === '') return json_response(['error'=>'Message required'], 422);
        $uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
        $stmt = $pdo->prepare('INSERT INTO feedback (user_id, message) VALUES (?, ?)');
        $stmt->execute([$uid, $msg]);
        return json_response(['message'=>'Thanks for your feedback'], 201);
    }

    if ($method === 'GET') {
        $stmt = $pdo->query('SELECT f.id, f.message, f.created_at, u.email FROM feedback f LEFT JOIN users u ON u.id=f.user_id ORDER BY f.created_at DESC LIMIT 100');
        return json_response(['items'=>$stmt->fetchAll()], 200);
    }

    json_response(['error'=>'Method Not Allowed'], 405);
} catch (Throwable $e) {
    app_log('feedback error: '.$e->getMessage());
    json_response(['error'=>'Server error'], 500);
}

?>









