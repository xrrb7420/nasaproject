<?php
// recommendations.php — Simple heuristic recommender based on recent history keywords
// FUTURE: replace with ML/AI recommender

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';

ensure_session();

function require_auth_reco(): int { if (!isset($_SESSION['user_id'])) { json_response(['error'=>'Unauthorized'], 401); exit; } return (int)$_SESSION['user_id']; }

try {
    $pdo = get_pdo();
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method !== 'GET') return json_response(['error'=>'Method Not Allowed'], 405);
    $uid = require_auth_reco();

    // Try recent recommendations cache first (last 6h)
    $stmt = $pdo->prepare('SELECT items, created_at FROM recommendations WHERE user_id=? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$uid]);
    $cached = $stmt->fetch();
    if ($cached && (time() - strtotime($cached['created_at'])) < 21600) {
        return json_response(['items'=>json_decode($cached['items'], true)], 200);
    }

    // Build simple keyword freq from last 20 history entries
    $h = $pdo->prepare('SELECT payload FROM history WHERE user_id=? ORDER BY created_at DESC LIMIT 20');
    $h->execute([$uid]);
    $freq = [];
    foreach ($h as $row) {
        $p = json_decode($row['payload'] ?? '{}', true);
        foreach (['q','keyword'] as $k) {
            if (!empty($p[$k])) {
                $tokens = preg_split('/[\s,;|]+/', strtolower((string)$p[$k]));
                foreach ($tokens as $t) { if ($t !== '') { $freq[$t] = ($freq[$t] ?? 0) + 1; } }
            }
        }
    }
    arsort($freq);
    $top = array_slice(array_keys($freq), 0, 3);
    $items = [];
    if ($top) {
        // Recommend local publications by top keywords
        $clauses = [];$params=[];
        foreach ($top as $i=>$kw) { $clauses[] = 'keywords LIKE :k'.$i; $params[':k'.$i] = like($kw); }
        $sql = 'SELECT id, title, authors, year FROM publications WHERE ' . implode(' OR ', $clauses) . ' ORDER BY year DESC LIMIT 10';
        $st = $pdo->prepare($sql);
        foreach ($params as $k=>$v) { $st->bindValue($k,$v); }
        $st->execute();
        $items = $st->fetchAll();
    }

    // Save cache
    $ins = $pdo->prepare('INSERT INTO recommendations (user_id, items) VALUES (?, ?)');
    $ins->execute([$uid, json_encode($items, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)]);
    return json_response(['items'=>$items], 200);
} catch (Throwable $e) {
    app_log('reco error: '.$e->getMessage());
    json_response(['error'=>'Server error'], 500);
}

?>









