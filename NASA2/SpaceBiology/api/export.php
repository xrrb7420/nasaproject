<?php
// export.php — Export search results as CSV using current query parameters

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';

require_method('GET');

try {
    $pdo = get_pdo();

    $q = trim((string)($_GET['q'] ?? ''));
    $yearStart = intval_safe($_GET['year_start'] ?? 0, 0);
    $yearEnd = intval_safe($_GET['year_end'] ?? 0, 0);
    $author = trim((string)($_GET['author'] ?? ''));
    $keyword = trim((string)($_GET['keyword'] ?? ''));

    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = 'MATCH (title, abstract, keywords, section_results, section_conclusion) AGAINST (:q IN NATURAL LANGUAGE MODE)';
        $params[':q'] = $q;
    }
    if ($yearStart > 0) { $where[] = 'year >= :ys'; $params[':ys'] = $yearStart; }
    if ($yearEnd > 0) { $where[] = 'year <= :ye'; $params[':ye'] = $yearEnd; }
    if ($author !== '') { $where[] = 'authors LIKE :au'; $params[':au'] = like($author); }
    if ($keyword !== '') { $where[] = 'keywords LIKE :kw'; $params[':kw'] = like($keyword); }
    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $sql = "SELECT id, title, authors, year, keywords, abstract FROM publications $whereSql ORDER BY year DESC, id DESC LIMIT 1000";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $filename = 'search_export_' . date('Ymd_His') . '.csv';
    $header = ['ID', 'Title', 'Authors', 'Year', 'Keywords', 'Abstract'];
    $iter = (function() use ($rows) {
        foreach ($rows as $r) {
            yield [
                $r['id'], $r['title'], $r['authors'], $r['year'], $r['keywords'], $r['abstract']
            ];
        }
    })();
    stream_csv($filename, $header, $iter);
} catch (Throwable $e) {
    app_log('export error: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Server error']);
}

?>









