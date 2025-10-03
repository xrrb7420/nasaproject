<?php
// faqs.php — Public list (GET) and admin create/update/delete (POST/PUT/DELETE) with simple token
// Admin token via .env: ADMIN_TOKEN=...

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';

function is_admin(): bool {
    global $ENV;
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+(.*)/i', $hdr, $m)) {
        return isset($ENV['ADMIN_TOKEN']) && hash_equals($ENV['ADMIN_TOKEN'], trim($m[1]));
    }
    return false;
}

try {
    $pdo = get_pdo();
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if ($method === 'GET') {
        $stmt = $pdo->query('SELECT id, question_en, answer_en, question_ar, answer_ar, created_at, updated_at FROM faqs ORDER BY id DESC');
        return json_response(['items'=>$stmt->fetchAll()], 200);
    }

    if ($method === 'POST') {
        if (!is_admin()) return json_response(['error'=>'Unauthorized'], 401);
        $data = get_json_input();
        $qe = trim((string)($data['question_en'] ?? ''));
        $ae = trim((string)($data['answer_en'] ?? ''));
        $qa = trim((string)($data['question_ar'] ?? ''));
        $aa = trim((string)($data['answer_ar'] ?? ''));
        if ($qe === '' || $ae === '') return json_response(['error'=>'question_en and answer_en required'], 422);
        $stmt = $pdo->prepare('INSERT INTO faqs (question_en, answer_en, question_ar, answer_ar) VALUES (?, ?, ?, ?)');
        $stmt->execute([$qe, $ae, $qa, $aa]);
        return json_response(['id'=>(int)$pdo->lastInsertId()], 201);
    }

    if ($method === 'PUT') {
        if (!is_admin()) return json_response(['error'=>'Unauthorized'], 401);
        $data = get_json_input();
        $id = intval_safe($data['id'] ?? 0, 0);
        if ($id<=0) return json_response(['error'=>'Invalid id'], 422);
        $qe = trim((string)($data['question_en'] ?? ''));
        $ae = trim((string)($data['answer_en'] ?? ''));
        $qa = trim((string)($data['question_ar'] ?? ''));
        $aa = trim((string)($data['answer_ar'] ?? ''));
        $stmt = $pdo->prepare('UPDATE faqs SET question_en=?, answer_en=?, question_ar=?, answer_ar=? WHERE id=?');
        $stmt->execute([$qe, $ae, $qa, $aa, $id]);
        return json_response(['message'=>'updated'], 200);
    }

    if ($method === 'DELETE') {
        if (!is_admin()) return json_response(['error'=>'Unauthorized'], 401);
        $id = intval_safe($_GET['id'] ?? 0, 0);
        if ($id<=0) return json_response(['error'=>'Invalid id'], 422);
        $stmt = $pdo->prepare('DELETE FROM faqs WHERE id=?');
        $stmt->execute([$id]);
        return json_response(['message'=>'deleted'], 200);
    }

    json_response(['error'=>'Method Not Allowed'], 405);
} catch (Throwable $e) {
    app_log('faqs error: '.$e->getMessage());
    json_response(['error'=>'Server error'], 500);
}

?>









