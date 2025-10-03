<?php
// osdr_proxy.php — Proxy to NASA OSDR Biological Data API with MySQL caching
// Base URL: https://visualization.osdr.nasa.gov/biodata/api/
// Supports types: dataset (by id), search (query text)

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';

require_method('GET');

const OSDR_BASE = 'https://visualization.osdr.nasa.gov/biodata/api/';

function http_get_json(string $url): array {
    global $ENV;
    // Prefer cURL
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ];
        // In local dev, relax SSL to avoid Windows CA issues
        if (($ENV['APP_ENV'] ?? 'local') === 'local') {
            $opts[CURLOPT_SSL_VERIFYPEER] = false;
            $opts[CURLOPT_SSL_VERIFYHOST] = 0;
        }
        curl_setopt_array($ch, $opts);
        $resp = curl_exec($ch);
        $err = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (!$err && $resp !== false && $code < 400) {
            $json = json_decode($resp, true);
            if (is_array($json)) return $json;
        }
    }
    // Fallback to file_get_contents
    $context = stream_context_create([
        'http' => ['timeout' => 20, 'ignore_errors' => true, 'header' => "Accept: application/json\r\n"],
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);
    $resp = @file_get_contents($url, false, $context);
    if ($resp === false) throw new RuntimeException('NASA API error');
    $json = json_decode($resp, true);
    if (!is_array($json)) throw new RuntimeException('Invalid NASA response');
    return $json;
}

try {
    $pdo = get_pdo();
    $type = strtolower(trim((string)($_GET['type'] ?? 'search')));
    $id = trim((string)($_GET['id'] ?? ''));
    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, intval_safe($_GET['page'] ?? 1, 1));
    $perPage = min(50, max(1, intval_safe($_GET['per_page'] ?? 10, 10)));

    // Build a canonical query key for cache
    $queryKey = json_encode(['type' => $type, 'id' => $id, 'q' => $q, 'page' => $page, 'per_page' => $perPage], JSON_UNESCAPED_UNICODE);

    // Check cache (not older than 24h)
    $stmt = $pdo->prepare('SELECT response, created_at FROM osdr_cache WHERE query = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$queryKey]);
    $cached = $stmt->fetch();
    if ($cached) {
        $created = strtotime($cached['created_at']);
        if ($created !== false && (time() - $created) < 86400) {
            return json_response($cached['response'] ? json_decode($cached['response'], true) : [], 200);
        }
    }

    // Build NASA API URL
    if ($type === 'dataset' && $id !== '') {
        // Example endpoint for datasets (navigation style)
        $url = OSDR_BASE . 'datasets/' . rawurlencode($id);
        $result = http_get_json($url);
    } else {
        // Search endpoint (query style). If official search path differs, adjust here.
        // Using a generic search route assumption: /search?q=
        $params = http_build_query(['q' => $q, 'page' => $page, 'per_page' => $perPage]);
        $url = OSDR_BASE . 'search?' . $params;
        try {
            $result = http_get_json($url);
        } catch (Throwable $e) {
            // Fallback: If search route not supported, try a broader datasets listing filter
            try {
                $url = OSDR_BASE . 'datasets?' . http_build_query(['q' => $q]);
                $result = http_get_json($url);
            } catch (Throwable $e2) {
                // One more fallback: studies endpoint
                $url = OSDR_BASE . 'studies?' . http_build_query(['q' => $q]);
                $result = http_get_json($url);
            }
        }
    }

    // Normalize pagination client-side if needed
    if (isset($result['items']) && is_array($result['items'])) {
        $items = $result['items'];
        $total = (int)($result['total'] ?? count($items));
        // If remote doesn't paginate, paginate locally
        if (!isset($result['page'])) {
            $offset = ($page - 1) * $perPage;
            $paged = array_slice($items, $offset, $perPage);
            $result = [ 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'items' => $paged ];
        }
    }

    // Store in cache
    $ins = $pdo->prepare('INSERT INTO osdr_cache (query, response) VALUES (?, ?)');
    $ins->execute([$queryKey, json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);

    json_response($result, 200);
} catch (Throwable $e) {
    app_log('osdr_proxy error: ' . $e->getMessage());
    json_response(['error' => 'NASA API not available'], 502);
}

?>

