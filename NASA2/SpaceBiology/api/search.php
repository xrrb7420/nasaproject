<?php
// search.php — Search publications with full-text and filters; server-side pagination

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';

require_method('GET');

try {
    $pdo = get_pdo();

    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, intval_safe($_GET['page'] ?? 1, 1));
    $perPage = intval_safe($_GET['per_page'] ?? 10, 10);
    if ($perPage < 1) $perPage = 10;
    if ($perPage > 50) $perPage = 50;
    $offset = ($page - 1) * $perPage;

    $yearStart = intval_safe($_GET['year_start'] ?? 0, 0);
    $yearEnd = intval_safe($_GET['year_end'] ?? 0, 0);
    $author = trim((string)($_GET['author'] ?? ''));
    $keyword = trim((string)($_GET['keyword'] ?? ''));

    $where = [];
    $params = [];
    $useFulltext = $q !== '';

    if ($useFulltext) {
        $where[] = 'MATCH (title, abstract, keywords, section_results, section_conclusion) AGAINST (:q IN NATURAL LANGUAGE MODE)';
        $params[':q'] = $q;
    } else if ($q !== '') { // fallback redundant, but kept for clarity
        $where[] = '(title LIKE :ql OR abstract LIKE :ql OR keywords LIKE :ql)';
        $params[':ql'] = like($q);
    }

    if ($yearStart > 0) { $where[] = 'year >= :ys'; $params[':ys'] = $yearStart; }
    if ($yearEnd > 0) { $where[] = 'year <= :ye'; $params[':ye'] = $yearEnd; }
    if ($author !== '') { $where[] = 'authors LIKE :au'; $params[':au'] = like($author); }
    if ($keyword !== '') { $where[] = 'keywords LIKE :kw'; $params[':kw'] = like($keyword); }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    // Count total
    $countSql = "SELECT COUNT(*) as cnt FROM publications $whereSql";
    $stmt = $pdo->prepare($countSql);
    foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
    $stmt->execute();
    $total = (int)$stmt->fetchColumn();

    // Fetch paginated results with basic fields
    $sql = "SELECT id, title, authors, year, keywords, SUBSTRING(abstract,1,400) AS abstract_snippet
            FROM publications
            $whereSql
            ORDER BY year DESC, id DESC
            LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $results = $stmt->fetchAll();

    $response = [
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'results' => $results,
    ];

    // Log history for authenticated users
    ensure_session();
    if (isset($_SESSION['user_id'])) {
        try {
            $payload = [ 'q'=>$q, 'year_start'=>$yearStart, 'year_end'=>$yearEnd, 'author'=>$author, 'keyword'=>$keyword, 'page'=>$page, 'per_page'=>$perPage ];
            $ins = $pdo->prepare('INSERT INTO history (user_id, action, payload) VALUES (?, ?, ?)');
            $ins->execute([(int)$_SESSION['user_id'], 'search', json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)]);
        } catch (Throwable $e) { /* ignore */ }
    }

    json_response($response, 200);
} catch (Throwable $e) {
    app_log('search error: ' . $e->getMessage());
    json_response(['error' => 'Server error'], 500);
}

?>

