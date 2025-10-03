<?php
// bookmark.php — Manage bookmarks for authenticated users (GET list, POST add, DELETE remove)

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';

ensure_session();

function require_auth(PDO $pdo): int {
    if (!isset($_SESSION['user_id'])) {
        json_response(['error' => 'Unauthorized'], 401);
        exit;
    }
    return (int)$_SESSION['user_id'];
}

try {
    $pdo = get_pdo();
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if ($method === 'GET') {
        $userId = require_auth($pdo);
        $stmt = $pdo->prepare('SELECT b.id, b.publication_id, p.title, p.authors, p.year FROM bookmarks b JOIN publications p ON p.id = b.publication_id WHERE b.user_id = ? ORDER BY b.created_at DESC');
        $stmt->execute([$userId]);
        $items = $stmt->fetchAll();
        return json_response(['bookmarks' => $items], 200);
    }

    if ($method === 'POST') {
        $userId = require_auth($pdo);
        $data = $_POST;
        if (empty($data)) { $data = get_json_input(); }
        $pubId = intval_safe($data['publication_id'] ?? 0, 0);
        if ($pubId <= 0) return json_response(['error' => 'Invalid publication_id'], 422);
        // Ensure publication exists
        $chk = $pdo->prepare('SELECT id FROM publications WHERE id = ?');
        $chk->execute([$pubId]);
        if (!$chk->fetch()) return json_response(['error' => 'Publication not found'], 404);
        // Insert bookmark
        $stmt = $pdo->prepare('INSERT IGNORE INTO bookmarks (user_id, publication_id) VALUES (?, ?)');
        $stmt->execute([$userId, $pubId]);
        return json_response(['message' => 'Bookmarked'], 201);
    }

    if ($method === 'DELETE') {
        $userId = require_auth($pdo);
        $pubId = intval_safe($_GET['publication_id'] ?? 0, 0);
        if ($pubId <= 0) return json_response(['error' => 'Invalid publication_id'], 422);
        $stmt = $pdo->prepare('DELETE FROM bookmarks WHERE user_id = ? AND publication_id = ?');
        $stmt->execute([$userId, $pubId]);
        return json_response(['message' => 'Removed'], 200);
    }

    json_response(['error' => 'Method Not Allowed'], 405);
} catch (Throwable $e) {
    app_log('bookmark error: ' . $e->getMessage());
    json_response(['error' => 'Server error'], 500);
}

?>









