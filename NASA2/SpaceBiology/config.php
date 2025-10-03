<?php
// config.php — Loads environment, sets up PDO, and provides API helpers

declare(strict_types=1);

// Ensure errors are visible in local but can be silenced in prod
$isCli = php_sapi_name() === 'cli';
ini_set('display_errors', '1');
error_reporting(E_ALL);

// Load .env
function load_env(string $baseDir): array {
    $env = [];
    $paths = [
        $baseDir . DIRECTORY_SEPARATOR . '.env',
        $baseDir . DIRECTORY_SEPARATOR . '.env.example',
    ];
    foreach ($paths as $path) {
        if (is_readable($path)) {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos(trim($line), '#') === 0 || strpos(trim($line), '//') === 0) {
                    continue;
                }
                if (strpos($line, '=') !== false) {
                    [$k, $v] = array_map('trim', explode('=', $line, 2));
                    $env[$k] = $v;
                }
            }
            break;
        }
    }
    return $env;
}

// Global config
$APP_BASE = __DIR__;
$ENV = load_env($APP_BASE);

// Hugging Face API Configuration
define('HUGGINGFACE_API_TOKEN', 'YOUR_HUGGINGFACE_TOKEN_HERE');
define('HUGGINGFACE_API_BASE', 'https://api-inference.huggingface.co/models/');

// Available models configuration
$HUGGINGFACE_MODELS = [
    'qa' => 'deepset/roberta-base-squad2',
    'summarization' => 'facebook/bart-large-cnn',
    'text_generation' => 'microsoft/DialoGPT-medium'
];

// Logging utility
function app_log(string $message): void {
    global $ENV, $APP_BASE;
    $logPath = $ENV['LOG_PATH'] ?? 'logs/app.log';
    $fullPath = $APP_BASE . DIRECTORY_SEPARATOR . $logPath;
    $dir = dirname($fullPath);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $date = date('c');
    @file_put_contents($fullPath, "[$date] $message\n", FILE_APPEND);
}

// Provide a shared PDO instance
function get_pdo(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    global $ENV;
    $host = $ENV['DB_HOST'] ?? '127.0.0.1';
    $port = (int)($ENV['DB_PORT'] ?? '3306');
    $db   = $ENV['DB_NAME'] ?? 'nasa';
    $user = $ENV['DB_USER'] ?? 'nasa_user';
    $pass = $ENV['DB_PASS'] ?? '';

    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
        // Ensure utf8mb4
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    } catch (Throwable $e) {
        app_log('DB connection failed: ' . $e->getMessage());
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Database connection failed']);
        exit;
    }
    return $pdo;
}

// JSON response helper
function json_response($data, int $status = 200): void {
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

// Require HTTP method
function require_method(string $method): void {
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== strtoupper($method)) {
        json_response(['error' => 'Method Not Allowed'], 405);
        exit;
    }
}

// Read JSON body
function get_json_input(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

// Secure session
function ensure_session(): void {
    global $ENV;
    if (session_status() === PHP_SESSION_NONE) {
        $cookieParams = session_get_cookie_params();
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => $cookieParams['path'] ?? '/',
            'domain' => $cookieParams['domain'] ?? '',
            'secure' => false, // set true behind HTTPS in prod
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $name = $ENV['SESSION_NAME'] ?? 'sbke_session';
        session_name($name);
        session_start();
    }
}

// Helper: sanitize like pattern
function like(string $s): string {
    return '%' . str_replace(['%', '_'], ['\\%', '\\_'], $s) . '%';
}

// Helper: safe int
function intval_safe($v, int $default = 0): int {
    if ($v === null || $v === '' || !is_numeric($v)) return $default;
    return (int)$v;
}

// Helper: CSV output
function stream_csv(string $filename, array $header, iterable $rows): void {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    $out = fopen('php://output', 'w');
    fputcsv($out, $header);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
}

// Helper: minimal HTML escape for frontend echo
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/**
 * Hugging Face API Client Class
 */
class HuggingFaceClient {
    private $apiToken;
    private $apiBase;
    
    public function __construct() {
        $this->apiToken = HUGGINGFACE_API_TOKEN;
        $this->apiBase = HUGGINGFACE_API_BASE;
    }
    
    /**
     * Make API request to Hugging Face model
     */
    public function makeRequest(string $model, array $payload, int $timeout = 30): array {
        $url = $this->apiBase . $model;
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
                'User-Agent: SpaceBiology-Chatbot/1.0'
            ]
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("cURL Error: " . $error);
        }
        
        if ($httpCode !== 200) {
            app_log("HuggingFace API Error: HTTP $httpCode - $response");
            throw new Exception("API request failed with HTTP code: $httpCode");
        }
        
        $decoded = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON response from API");
        }
        
        return $decoded;
    }
    
    /**
     * Question Answering using context
     */
    public function questionAnswer(string $question, string $context): string {
        global $HUGGINGFACE_MODELS;
        
        $payload = [
            'inputs' => [
                'question' => $question,
                'context' => $context
            ]
        ];
        
        try {
            $response = $this->makeRequest($HUGGINGFACE_MODELS['qa'], $payload);
            return $response['answer'] ?? 'I could not find an answer to your question.';
        } catch (Exception $e) {
            app_log("QA Error: " . $e->getMessage());
            return "I'm having trouble processing your question right now. Please try again later.";
        }
    }
    
    /**
     * Text summarization
     */
    public function summarize(string $text, int $maxLength = 150, int $minLength = 30): string {
        global $HUGGINGFACE_MODELS;
        
        $payload = [
            'inputs' => $text,
            'parameters' => [
                'max_length' => $maxLength,
                'min_length' => $minLength,
                'do_sample' => false
            ]
        ];
        
        try {
            $response = $this->makeRequest($HUGGINGFACE_MODELS['summarization'], $payload);
            return $response[0]['summary_text'] ?? 'Unable to generate summary.';
        } catch (Exception $e) {
            app_log("Summarization Error: " . $e->getMessage());
            return "I'm having trouble summarizing the text right now. Please try again later.";
        }
    }
    
    /**
     * General text generation/conversation
     */
    public function generateText(string $input): string {
        global $HUGGINGFACE_MODELS;
        
        $payload = [
            'inputs' => $input,
            'parameters' => [
                'max_length' => 100,
                'temperature' => 0.7,
                'do_sample' => true
            ]
        ];
        
        try {
            $response = $this->makeRequest($HUGGINGFACE_MODELS['text_generation'], $payload);
            if (isset($response[0]['generated_text'])) {
                // Remove the input from the generated text
                $generated = $response[0]['generated_text'];
                $cleanResponse = str_replace($input, '', $generated);
                return trim($cleanResponse) ?: "I understand your message, but I'm not sure how to respond.";
            }
            return "I'm not sure how to respond to that.";
        } catch (Exception $e) {
            app_log("Text Generation Error: " . $e->getMessage());
            return "I'm having trouble generating a response right now. Please try again later.";
        }
    }
}

/**
 * Get sample SB_publication_PMC dataset for testing
 * TODO: Replace this with real database queries to your SB_publication_PMC table later
 */
function getSB_publication_PMC_SampleData(): array {
    return [
        'publications' => [
            [
                'pmc_id' => 'PMC8234567',
                'title' => 'Effects of Microgravity on Plant Cell Wall Development in Space Biology',
                'authors' => 'Smith, J.A., Johnson, M.B., Williams, C.D.',
                'journal' => 'Space Biology Research',
                'year' => 2023,
                'abstract' => 'This study investigates how microgravity conditions affect plant cell wall formation and development. We conducted experiments aboard the International Space Station using Arabidopsis thaliana seedlings. Results show that microgravity significantly alters cellulose deposition patterns and lignin formation in plant cell walls. These changes affect plant structural integrity and may impact food production systems for long-duration space missions.',
                'keywords' => 'microgravity, plant biology, cell wall, space agriculture, ISS experiments'
            ],
            [
                'pmc_id' => 'PMC8234568', 
                'title' => 'Bone Density Changes in Astronauts During Long-Duration Spaceflight',
                'authors' => 'Anderson, K.L., Brown, R.T., Davis, S.M.',
                'journal' => 'Aerospace Medicine and Human Performance',
                'year' => 2022,
                'abstract' => 'Long-duration spaceflight results in significant bone density loss in astronauts, posing risks for mission success and crew health. This longitudinal study tracked bone mineral density changes in 24 astronauts during 6-month ISS missions. Results indicate an average bone loss of 1.5% per month in weight-bearing bones, with the hip and spine most affected. Exercise countermeasures reduced but did not eliminate bone loss.',
                'keywords' => 'bone density, spaceflight, astronauts, microgravity, countermeasures'
            ],
            [
                'pmc_id' => 'PMC8234569',
                'title' => 'Microbial Behavior and Antibiotic Resistance in Space Environment', 
                'authors' => 'Chen, L.X., Martinez, P.J., Thompson, A.R.',
                'journal' => 'Astrobiology and Space Microbiology',
                'year' => 2023,
                'abstract' => 'The space environment presents unique challenges for microbial control and astronaut health. This study examines how common pathogenic bacteria behave in microgravity conditions and their response to standard antibiotics. Microgravity conditions led to increased biofilm formation, altered gene expression patterns, and enhanced antibiotic resistance in both bacterial species.',
                'keywords' => 'microbiology, space medicine, antibiotic resistance, biofilms, ISS'
            ],
            [
                'pmc_id' => 'PMC8234570',
                'title' => 'Cardiovascular Deconditioning and Exercise Countermeasures in Spaceflight',
                'authors' => 'Rodriguez, M.A., Kim, S.H., Patel, N.K.',
                'journal' => 'Journal of Applied Physiology in Space', 
                'year' => 2022,
                'abstract' => 'Cardiovascular deconditioning is a major physiological challenge during spaceflight, characterized by reduced cardiac output, orthostatic intolerance, and decreased exercise capacity. Data from 156 astronauts shows consistent patterns of cardiovascular adaptation to microgravity. Current exercise protocols provide partial protection but do not fully prevent deconditioning.',
                'keywords' => 'cardiovascular system, deconditioning, exercise, countermeasures, spaceflight physiology'
            ],
            [
                'pmc_id' => 'PMC8234571',
                'title' => 'Radiation Effects on DNA Repair Mechanisms in Space Biology',
                'authors' => 'Wilson, D.R., Lee, H.J., Garcia, F.M.',
                'journal' => 'Radiation Research in Space',
                'year' => 2023,
                'abstract' => 'Space radiation poses significant risks to astronaut health through DNA damage and impaired cellular repair mechanisms. Heavy ion radiation caused 5-fold more DNA double-strand breaks than equivalent doses of gamma radiation. Results show that space-relevant radiation doses cause persistent DNA double-strand breaks and downregulate key repair genes including BRCA1, ATM, and p53. These findings suggest increased cancer risk during long-duration missions.',
                'keywords' => 'space radiation, DNA repair, cosmic rays, astronaut health, cancer risk'
            ],
            [
                'pmc_id' => 'PMC8234572',
                'title' => 'Sleep Disruption and Circadian Rhythm Changes in Space Environment',
                'authors' => 'Taylor, S.K., Roberts, L.M., Zhang, W.Y.',
                'journal' => 'Sleep Medicine in Space',
                'year' => 2023,
                'abstract' => 'Astronauts experience significant sleep disruption during spaceflight due to altered light-dark cycles and microgravity effects. Sleep quality decreased by 40% compared to preflight measurements, with increased sleep fragmentation and reduced REM sleep. Circadian melatonin rhythms were delayed by 2-3 hours. These sleep disturbances affect cognitive performance, mood, and immune function during missions.',
                'keywords' => 'sleep, circadian rhythm, melatonin, cognitive performance, spaceflight'
            ],
            [
                'pmc_id' => 'PMC8234573',
                'title' => 'Muscle Atrophy and Protein Synthesis in Microgravity Conditions',
                'authors' => 'Johnson, R.P., Miller, K.A., Thompson, D.L.',
                'journal' => 'Muscle Research International',
                'year' => 2022,
                'abstract' => 'Microgravity exposure leads to rapid muscle atrophy, with astronauts losing 20% of muscle mass within 5-11 days of spaceflight. Protein synthesis rates decrease by 30% while protein breakdown increases significantly. Type I slow-twitch fibers are more affected than Type II fast-twitch fibers. Exercise countermeasures using resistance training can reduce muscle loss by approximately 50%.',
                'keywords' => 'muscle atrophy, protein synthesis, microgravity, exercise countermeasures, spaceflight'
            ],
            [
                'pmc_id' => 'PMC8234574',
                'title' => 'Immune System Dysfunction During Long-Duration Space Missions',
                'authors' => 'Adams, P.C., Singh, M.R., O\'Connor, J.F.',
                'journal' => 'Immunology in Space',
                'year' => 2023,
                'abstract' => 'Space environment causes significant immune system dysfunction including decreased T-cell activation, reduced antibody production, and impaired wound healing. Natural killer cell activity decreases by 50% during the first month of spaceflight. Stress hormones like cortisol remain elevated throughout missions, contributing to immunosuppression. These changes increase susceptibility to infections and may affect vaccine efficacy.',
                'keywords' => 'immune system, T-cells, antibodies, natural killer cells, immunosuppression'
            ],
            [
                'pmc_id' => 'PMC8234575',
                'title' => 'Fluid Shifts and Intracranial Pressure Changes in Microgravity',
                'authors' => 'Cooper, N.T., Evans, A.L., Mitchell, S.B.',
                'journal' => 'Neurological Effects of Spaceflight',
                'year' => 2022,
                'abstract' => 'Microgravity causes significant fluid redistribution from lower to upper body regions, leading to facial puffiness and increased intracranial pressure. Approximately 2 liters of fluid shift occurs within the first few days of spaceflight. This fluid shift contributes to visual impairment and intracranial pressure syndrome (VIIP) observed in 60% of long-duration astronauts. MRI studies show optic disc swelling and posterior globe flattening.',
                'keywords' => 'fluid shifts, intracranial pressure, VIIP, visual impairment, optic disc swelling'
            ],
            [
                'pmc_id' => 'PMC8234576',
                'title' => 'Psychological Stress and Mental Health in Isolated Space Environments',
                'authors' => 'Bennett, L.K., Rodriguez, C.M., White, T.J.',
                'journal' => 'Space Psychology Review',
                'year' => 2023,
                'abstract' => 'Extended isolation and confinement during space missions create significant psychological stressors affecting crew mental health. Common symptoms include mood changes, irritability, and decreased motivation occurring in 70% of crew members after 3 months. Social dynamics become strained in small groups, with interpersonal conflicts increasing over time. Countermeasures include regular psychological support sessions and recreational activities.',
                'keywords' => 'psychological stress, mental health, isolation, confinement, crew dynamics'
            ],
            [
                'pmc_id' => 'PMC8234577',
                'title' => 'Reproductive Biology and Fertility in Space Environment',
                'authors' => 'Foster, J.D., Kumar, A.S., Williams, M.E.',
                'journal' => 'Reproductive Space Biology',
                'year' => 2022,
                'abstract' => 'Space radiation and microgravity significantly impact reproductive biology in both male and female organisms. Sperm concentration decreased by 40% in space-exposed samples, with reduced motility and increased DNA fragmentation. Female reproductive cycles showed disruption with irregular hormone patterns. Animal studies indicate reduced fertility rates and increased embryonic abnormalities in space conditions.',
                'keywords' => 'reproductive biology, fertility, sperm quality, hormone disruption, embryonic development'
            ],
            [
                'pmc_id' => 'PMC8234578',
                'title' => 'Wound Healing and Tissue Repair in Microgravity Conditions',
                'authors' => 'Parker, D.M., Lee, S.Y., Johnson, R.K.',
                'journal' => 'Tissue Engineering in Space',
                'year' => 2023,
                'abstract' => 'Wound healing is significantly impaired in microgravity environments, with healing rates 25-40% slower than Earth conditions. Collagen synthesis decreases while inflammatory responses are prolonged. Fibroblast migration and proliferation are reduced due to altered cell-matrix interactions. These findings have critical implications for medical procedures during long-duration space missions and potential surgical interventions.',
                'keywords' => 'wound healing, tissue repair, collagen synthesis, fibroblast migration, medical procedures'
            ]
        ]
    ];
}

/**
 * Search SB_publication_PMC dataset for relevant context
 * TODO: Replace with actual database search when you have the full dataset
 */
function searchSB_publication_PMC(string $query): array {
    $publications = getSB_publication_PMC_SampleData()['publications'];
    $query = strtolower(trim($query));
    $relevantPubs = [];
    
    foreach ($publications as $pub) {
        $searchText = strtolower($pub['title'] . ' ' . $pub['abstract'] . ' ' . $pub['keywords']);
        
        // Simple keyword matching - replace with proper search algorithm later
        $keywords = ['microgravity', 'bone', 'plant', 'cell', 'cardiovascular', 'radiation', 'DNA', 'antibiotic', 'bacteria', 'astronaut', 'spaceflight', 'ISS', 'space'];
        
        $score = 0;
        foreach ($keywords as $keyword) {
            if (strpos($query, $keyword) !== false && strpos($searchText, $keyword) !== false) {
                $score += 2;
            }
        }
        
        // Check for general matches
        $queryWords = explode(' ', $query);
        foreach ($queryWords as $word) {
            if (strlen($word) > 3 && strpos($searchText, $word) !== false) {
                $score += 1;
            }
        }
        
        if ($score > 0) {
            $pub['relevance_score'] = $score;
            $relevantPubs[] = $pub;
        }
    }
    
    // Sort by relevance score
    usort($relevantPubs, function($a, $b) {
        return $b['relevance_score'] <=> $a['relevance_score'];
    });
    
    return array_slice($relevantPubs, 0, 3); // Return top 3 most relevant
}

/**
 * Get context text from SB_publication_PMC for Q&A
 */
function getContextFromSB_publication_PMC(string $query): string {
    $relevantPubs = searchSB_publication_PMC($query);
    
    if (empty($relevantPubs)) {
        return ""; // No relevant context found
    }
    
    $context = "";
    foreach ($relevantPubs as $pub) {
        $context .= "Title: " . $pub['title'] . "\n";
        $context .= "Authors: " . $pub['authors'] . "\n";
        $context .= "Journal: " . $pub['journal'] . " (" . $pub['year'] . ")\n";
        $context .= "Abstract: " . $pub['abstract'] . "\n";
        $context .= "PMC ID: " . $pub['pmc_id'] . "\n\n";
    }
    
    return trim($context);
}

/**
 * Enhanced SB_publication_PMC Q&A response generator
 * Follows exact requirements: top 3 passages, 2-3 sentences, exact source format
 */
function generateSB_publication_PMC_Response(string $userMessage, HuggingFaceClient $hfClient, array $conversationContext = []): string {
    // Get top 3 relevant publications from SB_publication_PMC dataset
    $relevantPubs = searchSB_publication_PMC($userMessage);
    
    // If no relevant context found in dataset
    if (empty($relevantPubs)) {
        return "I'm not sure, this dataset may not contain that information.";
    }
    
    // Take top 3 most relevant publications
    $top3Pubs = array_slice($relevantPubs, 0, 3);
    
    // Create context from top 3 passages
    $context = "";
    foreach ($top3Pubs as $pub) {
        $context .= "Publication: " . $pub['title'] . "\n";
        $context .= "Abstract: " . $pub['abstract'] . "\n\n";
    }
    
    // Use Q&A model with the retrieved context
    try {
        $answer = $hfClient->questionAnswer($userMessage, $context);
        
        // Ensure answer is concise (2-3 sentences)
        $sentences = preg_split('/(?<=[.!?])\s+/', $answer);
        if (count($sentences) > 3) {
            $answer = implode(' ', array_slice($sentences, 0, 3));
        }
        
        // Add exact source format as specified
        $sources = "\n\nSources:";
        foreach ($top3Pubs as $pub) {
            $sources .= "\n• " . $pub['title'] . " (" . $pub['pmc_id'] . ")";
        }
        
        return $answer . $sources;
        
    } catch (Exception $e) {
        return "I'm not sure, this dataset may not contain that information.";
    }
}

/**
 * Session-based conversation memory for follow-up questions
 */
function getConversationContext(): array {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    return $_SESSION['chat_context'] ?? [];
}

function updateConversationContext(string $question, string $answer, array $sources): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['chat_context'])) {
        $_SESSION['chat_context'] = [];
    }
    
    // Keep last 5 exchanges for context
    $_SESSION['chat_context'][] = [
        'question' => $question,
        'answer' => $answer,
        'sources' => $sources,
        'timestamp' => time()
    ];
    
    // Limit context to last 5 exchanges
    if (count($_SESSION['chat_context']) > 5) {
        $_SESSION['chat_context'] = array_slice($_SESSION['chat_context'], -5);
    }
}

?>


