<?php
// summary.php — Local extractive summarizer using TF-IDF-like sentence scoring
// FUTURE: replace local summarizer with OpenAI / other API here

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

function split_sentences(string $text): array {
    $text = preg_replace('/\s+/', ' ', trim($text));
    $parts = preg_split('/(?<=[\.!?])\s+/', $text);
    $sentences = [];
    foreach ($parts as $s) {
        $s = trim($s);
        if ($s !== '') $sentences[] = $s;
    }
    return $sentences;
}

function tokenize_words(string $text): array {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9\s]/', ' ', $text);
    $tokens = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
    return $tokens;
}

function summarize_text(string $text, string $mode = 'short'): string {
    $sentences = split_sentences($text);
    if (count($sentences) <= 2) return implode(' ', $sentences);

    $allWords = tokenize_words($text);
    $total = max(1, count($allWords));
    $freq = array_count_values($allWords);

    // Stopwords minimal
    $stop = array_flip(['the','and','or','a','an','of','to','in','on','for','with','is','are','was','were','by','we','our','their','this','that','as','at','from']);

    // Compute sentence scores: normalized term frequency weighted by sentence length
    $scores = [];
    foreach ($sentences as $i => $s) {
        $tokens = tokenize_words($s);
        $len = max(1, count($tokens));
        $score = 0.0;
        foreach ($tokens as $t) {
            if (isset($stop[$t])) continue;
            $tf = ($freq[$t] ?? 0) / $total;
            $score += $tf;
        }
        $scores[$i] = $score / sqrt($len);
    }

    arsort($scores); // highest first
    $pick = ($mode === 'detailed') ? 5 : 3;
    $topIdx = array_slice(array_keys($scores), 0, $pick);
    sort($topIdx); // keep original order

    $summary = [];
    foreach ($topIdx as $idx) { $summary[] = $sentences[$idx]; }
    return implode(' ', $summary);
}

try {
    $pdo = get_pdo();
    if ($method === 'GET') {
        $id = intval_safe($_GET['id'] ?? 0, 0);
        $mode = $_GET['mode'] ?? 'short';
        $text = trim((string)($_GET['text'] ?? ''));
        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT abstract, section_results, section_conclusion FROM publications WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) return json_response(['error' => 'Not found'], 404);
            $content = trim(($row['abstract'] ?? '') . ' ' . ($row['section_results'] ?? '') . ' ' . ($row['section_conclusion'] ?? ''));
            $summary = summarize_text($content, $mode);
            return json_response(['source' => 'local', 'summary' => $summary], 200);
        }
        if ($text !== '') {
            $summary = summarize_text($text, $mode);
            return json_response(['source' => 'local', 'summary' => $summary], 200);
        }
        return json_response(['error' => 'Provide id or text'], 422);
    }

    if ($method === 'POST') {
        $data = get_json_input();
        $mode = $data['mode'] ?? 'short';
        $text = trim((string)($data['text'] ?? ''));
        $id = intval_safe($data['id'] ?? 0, 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT abstract, section_results, section_conclusion FROM publications WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) return json_response(['error' => 'Not found'], 404);
            $content = trim(($row['abstract'] ?? '') . ' ' . ($row['section_results'] ?? '') . ' ' . ($row['section_conclusion'] ?? ''));
            $summary = summarize_text($content, $mode);
            return json_response(['source' => 'local', 'summary' => $summary], 200);
        }
        if ($text !== '') {
            $summary = summarize_text($text, $mode);
            return json_response(['source' => 'local', 'summary' => $summary], 200);
        }
        return json_response(['error' => 'Provide id or text'], 422);
    }

    json_response(['error' => 'Method Not Allowed'], 405);
} catch (Throwable $e) {
    app_log('summary error: ' . $e->getMessage());
    json_response(['error' => 'Server error'], 500);
}

?>









