<?php
// get_publication.php — Returns full publication by id and related items by shared keywords/authors

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';

require_method('GET');

function extract_keywords(string $kw): array {
    $kw = strtolower($kw);
    $parts = preg_split('/[;,\|]/', $kw);
    $clean = [];
    foreach ($parts as $p) {
        $t = trim($p);
        if ($t !== '') $clean[] = $t;
    }
    return array_slice($clean, 0, 10);
}

try {
    $pdo = get_pdo();
    $id = intval_safe($_GET['id'] ?? 0, 0);
    if ($id <= 0) return json_response(['error' => 'Invalid id'], 422);

    $stmt = $pdo->prepare('SELECT * FROM publications WHERE id = ?');
    $stmt->execute([$id]);
    $pub = $stmt->fetch();
    if (!$pub) return json_response(['error' => 'Not found'], 404);

    // Related by keywords and authors
    $related = [];
    $kwList = extract_keywords((string)($pub['keywords'] ?? ''));
    $authorTokens = array_map('trim', explode(';', strtolower((string)$pub['authors'])));

    $clauses = [];
    $params = [':id' => $id];
    foreach ($kwList as $i => $kw) {
        $clauses[] = "keywords LIKE :kw$i";
        $params[":kw$i"] = like($kw);
    }
    foreach ($authorTokens as $i => $au) {
        if ($au === '') continue;
        $clauses[] = "LOWER(authors) LIKE :au$i";
        $params[":au$i"] = like($au);
    }
    if ($clauses) {
        $sql = 'SELECT id, title, authors, year FROM publications WHERE id <> :id AND (' . implode(' OR ', $clauses) . ') ORDER BY year DESC LIMIT 8';
        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
        $stmt->execute();
        $related = $stmt->fetchAll();
    }

    json_response(['publication' => $pub, 'related' => $related], 200);
} catch (Throwable $e) {
    app_log('get_publication error: ' . $e->getMessage());
    json_response(['error' => 'Server error'], 500);
}

?>


