<?php
// preferences.php — Get/Set user preferences (lang/theme)

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';

ensure_session();

function require_auth_pref(): int {
    if (!isset($_SESSION['user_id'])) { json_response(['error'=>'Unauthorized'], 401); exit; }
    return (int)$_SESSION['user_id'];
}

try {
    $pdo = get_pdo();
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if ($method === 'GET') {
        $uid = require_auth_pref();
        $stmt = $pdo->prepare('SELECT lang, theme FROM preferences WHERE user_id=?');
        $stmt->execute([$uid]);
        $row = $stmt->fetch();
        if (!$row) $row = ['lang'=>'en','theme'=>'light'];
        return json_response($row, 200);
    }

    if ($method === 'POST') {
        $uid = require_auth_pref();
        $data = get_json_input();
        $lang = in_array(($data['lang'] ?? 'en'), ['en','ar'], true) ? $data['lang'] : 'en';
        $theme = in_array(($data['theme'] ?? 'light'), ['light','dark'], true) ? $data['theme'] : 'light';
        $stmt = $pdo->prepare('INSERT INTO preferences (user_id, lang, theme) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE lang=VALUES(lang), theme=VALUES(theme)');
        $stmt->execute([$uid, $lang, $theme]);
        return json_response(['message'=>'saved'], 200);
    }

    json_response(['error'=>'Method Not Allowed'], 405);
} catch (Throwable $e) {
    app_log('preferences error: '.$e->getMessage());
    json_response(['error'=>'Server error'], 500);
}

?>






