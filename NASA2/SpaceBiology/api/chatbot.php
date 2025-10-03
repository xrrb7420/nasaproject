<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';

require_method('POST');

try {
    $pdo = get_pdo();
    $data = get_json_input();
    if (empty($data)) {
        // Support form-encoded as fallback
        $data = $_POST;
    }
    
    $message = trim((string)($data['message'] ?? ''));
    if ($message === '') {
        json_response(['error' => 'Message required'], 422);
        return;
    }
    
    // Optional: Allow model selection from frontend
    $requestedModel = $data['model'] ?? 'auto';
    $maxTokens = intval_safe($data['max_tokens'] ?? 150, 150);
    
    // Initialize Hugging Face client
    $hfClient = new HuggingFaceClient();
    
    // Start session for conversation context
    ensure_session();
    
    // Get conversation context for follow-up questions
    $conversationContext = getConversationContext();
    
    // Generate AI response based on user input
    $reply = generateChatbotResponse($message, $hfClient, $requestedModel, $maxTokens, $conversationContext);
    
    // Update conversation context
    if ($requestedModel === 'auto' && !str_starts_with($message, '/')) {
        $relevantPubs = searchSB_publication_PMC($message);
        $sources = array_slice($relevantPubs, 0, 3);
        updateConversationContext($message, $reply, $sources);
    }
    
    // Log conversation to database
    try {
        $stmt = $pdo->prepare('INSERT INTO chat_logs (user_message, bot_reply, model_used, created_at) VALUES (?, ?, ?, NOW())');
        $stmt->execute([$message, $reply, $requestedModel]);
    } catch (Exception $e) {
        // Log database error but don't fail the response
        app_log('Database logging failed: ' . $e->getMessage());
    }
    
    // Return successful response
    json_response([
        'reply' => $reply,
        'model_used' => $requestedModel,
        'timestamp' => date('c')
    ], 200);
    
} catch (Throwable $e) {
    app_log('Chatbot error: ' . $e->getMessage());
    json_response([
        'error' => 'I apologize, but I\'m experiencing technical difficulties. Please try again in a moment.',
        'debug' => $e->getMessage() // Remove this in production
    ], 500);
}

/**
 * Generate chatbot response using appropriate AI model
 * 
 * @param string $message User's input message
 * @param HuggingFaceClient $hfClient Initialized HF client
 * @param string $requestedModel Model preference ('auto', 'qa', 'summarization', 'generation')
 * @param int $maxTokens Maximum response length
 * @return string AI-generated response
 */
function generateChatbotResponse(string $message, HuggingFaceClient $hfClient, string $requestedModel = 'auto', int $maxTokens = 150, array $conversationContext = []): string {
    
    // Handle special commands
    if (preg_match('/^\/(\w+)(?:\s+(.*))?$/', trim($message), $matches)) {
        $command = strtolower($matches[1]);
        $args = $matches[2] ?? '';
        
        switch ($command) {
            case 'help':
                return getHelpMessage();
            case 'models':
                return getAvailableModels();
            case 'summarize':
                if (empty($args)) {
                    return "Please provide text to summarize. Example: /summarize Tell me about the Apollo program";
                }
                return localSummarize(getSampleContentForTopic($args), $maxTokens);
            case 'topics':
                return getAvailableTopics();
            default:
                return "Unknown command: /$command. Type /help for available commands.";
        }
    }
    
    // Use SB_publication_PMC focused Q&A if model is 'auto'
    if ($requestedModel === 'auto') {
        return localAnswerFromPublications($message, $maxTokens, $conversationContext);
    }
    
    // Use specific model if requested
    switch ($requestedModel) {
        case 'qa':
            return localAnswerFromPublications($message, $maxTokens, $conversationContext);
            
        case 'summarization':
            $relevantPubs = searchSB_publication_PMC($message);
            if (empty($relevantPubs)) {
                return "I'm not sure, this dataset may not contain that information.";
            }
            $content = $relevantPubs[0]['abstract']; // Summarize the most relevant abstract
            $summary = localSummarize($content, $maxTokens);
            
            // Add source information
            $sources = "\n\nSources:\n• " . $relevantPubs[0]['title'] . " (" . $relevantPubs[0]['pmc_id'] . ")";
            return $summary . $sources;
            
        case 'generation':
            return localGenerateText($message, $maxTokens);
            
        default:
            // Fallback to SB_publication_PMC response
            return localAnswerFromPublications($message, $maxTokens, $conversationContext);
    }
}

/**
 * Get sample content based on detected topic in user message
 * TODO: Replace with database queries to real content
 */
function getSampleContentForTopic(string $message): string {
    $sampleData = getSampleNASAData();
    $message = strtolower($message);
    
    // Topic detection based on keywords
    if (preg_match('/\b(apollo|moon|lunar|armstrong|aldrin|neil)\b/', $message)) {
        return $sampleData['missions']['apollo'];
    } elseif (preg_match('/\b(iss|space station|international|orbit|astronaut)\b/', $message)) {
        return $sampleData['missions']['iss'];
    } elseif (preg_match('/\b(mars|rover|red planet|curiosity|perseverance|opportunity|spirit)\b/', $message)) {
        return $sampleData['missions']['mars_rovers'];
    } elseif (preg_match('/\b(biology|life|organism|plant|animal|microgravity|experiment)\b/', $message)) {
        return $sampleData['missions']['space_biology'];
    } elseif (preg_match('/\b(artemis|future|return|gateway|sls|orion)\b/', $message)) {
        return $sampleData['missions']['artemis'];
    }
    
    // Default to general NASA context
    return $sampleData['context_text'];
}

/**
 * Get help message for chatbot commands
 */
function getHelpMessage(): string {
    return "🔬 SB_publication_PMC Assistant:\n\n" .
           "I answer questions based only on the SB_publication_PMC dataset.\n\n" .
           "• Ask questions about space biology research\n" .
           "• Request summaries of publications\n" .
           "• Use commands:\n" .
           "  /help - Show this help\n" .
           "  /topics - Available research topics\n" .
           "  /models - Available AI models\n\n" .
           "Examples:\n" .
           "• 'What are the effects of microgravity on plants?'\n" .
           "• 'How does spaceflight affect bone density?'\n" .
           "• 'Tell me about radiation effects on DNA'\n" .
           "• 'What happens to bacteria in space?'\n\n" .
           "Note: If information isn't in SB_publication_PMC, I'll let you know.";
}

/**
 * Get available AI models information
 */
function getAvailableModels(): string {
    $info = "🧩 Local Modes (rule-based, no AI/no external dependency):\n\n";
    $info .= "• Q&A over SB_publication_PMC (keyword retrieval + extractive snippets)\n";
    $info .= "• Summarization (first sentences within budget)\n";
    $info .= "• Text Generation (template echo)\n\n";
    $info .= "All responses are produced locally via deterministic rules (no ML model).";
    return $info;
}

/**
 * Get available topics for discussion
 */
function getAvailableTopics(): string {
    $publications = getSB_publication_PMC_SampleData()['publications'];
    
    $topics = "🔬 Available Research Topics in SB_publication_PMC:\n\n";
    foreach ($publications as $pub) {
        $topics .= "• " . $pub['title'] . "\n";
        $topics .= "  Authors: " . $pub['authors'] . "\n";
        $topics .= "  PMC ID: " . $pub['pmc_id'] . "\n\n";
    }
    
    $topics .= "You can ask questions about any of these research areas!";
    return $topics;
}

/**
 * Local naive summarization (first N sentences within token budget)
 */
function localSummarize(string $text, int $maxTokens = 150): string {
    $text = trim($text);
    if ($text === '') {
        return '';
    }
    $sentences = preg_split('/(?<=[.!?])\s+/', $text);
    $summary = '';
    $approxTokens = 0;
    foreach ($sentences as $sentence) {
        $sentence = trim($sentence);
        if ($sentence === '') continue;
        $wordCount = str_word_count($sentence);
        if ($approxTokens + $wordCount > $maxTokens) break;
        $summary .= ($summary === '' ? '' : ' ') . $sentence;
        $approxTokens += $wordCount;
    }
    if ($summary === '') {
        // Fallback to truncation by words
        $words = preg_split('/\s+/', $text);
        $summary = implode(' ', array_slice($words, 0, max(1, $maxTokens)));
    }
    return $summary;
}

/**
 * Local simple generation (echo prompt with cautious preface and brevity)
 */
function localGenerateText(string $prompt, int $maxTokens = 150): string {
    $prompt = trim($prompt);
    $preface = "(Local model) ";
    $body = localSummarize($prompt, $maxTokens - str_word_count($preface));
    return $preface . $body;
}

/**
 * Local QA over SB_publication_PMC via simple retrieval + synthesis
 */
function localAnswerFromPublications(string $question, int $maxTokens = 150, array $conversationContext = []): string {
    $results = searchSB_publication_PMC($question);
    if (empty($results)) {
        return "I couldn't find relevant information in SB_publication_PMC for that query.";
    }

    // Rank by simple keyword overlap against title+abstract
    $keywords = extractKeywords($question);
    $scored = [];
    foreach ($results as $pub) {
        $text = strtolower(((string)($pub['title'] ?? '')) . ' ' . ((string)($pub['abstract'] ?? '')));
        $score = scoreByKeywordOverlap($text, $keywords);
        $pub['_score'] = $score;
        $scored[] = $pub;
    }
    usort($scored, function($a, $b) { return ($b['_score'] ?? 0) <=> ($a['_score'] ?? 0); });
    $top = array_slice($scored, 0, 3);

    // Extract sentences from abstracts that contain the most keywords
    $snippets = [];
    foreach ($top as $pub) {
        $title = $pub['title'] ?? 'Untitled';
        $pmc = $pub['pmc_id'] ?? 'N/A';
        $abstract = trim((string)($pub['abstract'] ?? ''));
        if ($abstract === '') {
            continue;
        }
        $sentences = preg_split('/(?<=[.!?])\s+/', $abstract);
        $bestSentences = [];
        foreach ($sentences as $s) {
            $sScore = scoreByKeywordOverlap(strtolower($s), $keywords);
            if ($sScore > 0) {
                $bestSentences[] = ['text' => trim($s), 'score' => $sScore];
            }
        }
        usort($bestSentences, function($a, $b) { return $b['score'] <=> $a['score']; });
        $joined = '';
        $budget = (int) max(30, $maxTokens / 3);
        $acc = 0;
        foreach ($bestSentences as $bs) {
            $wc = str_word_count($bs['text']);
            if ($acc + $wc > $budget) break;
            $joined .= ($joined === '' ? '' : ' ') . $bs['text'];
            $acc += $wc;
        }
        if ($joined === '') {
            $joined = localSummarize($abstract, $budget);
        }
        $snippets[] = "- " . $title . " (" . $pmc . "): " . $joined;
    }

    $answerIntro = "Based on SB_publication_PMC (rule-based), here are relevant findings:";
    $answerBody = implode("\n", $snippets);
    $sources = "\n\nSources:\n";
    foreach ($top as $pub) {
        $sources .= "• " . ($pub['title'] ?? 'Untitled') . " (" . ($pub['pmc_id'] ?? 'N/A') . ")\n";
    }

    $composed = $answerIntro . "\n\n" . $answerBody . $sources;
    $words = preg_split('/\s+/', $composed);
    if (count($words) > $maxTokens * 2) {
        $composed = implode(' ', array_slice($words, 0, $maxTokens * 2)) . '…';
    }
    // Optionally enrich with KG entities if service is available
    $kgEntities = callLocalKGEntities($question . "\n" . strip_tags($answerBody));
    if (!empty($kgEntities)) {
        $composed .= "\n\nEntities:";
        foreach ($kgEntities as $ent) {
            $composed .= "\n• [" . ($ent['label'] ?? 'ENT') . "] " . ($ent['text'] ?? '');
        }
    }
    return $composed;
}

/**
 * Extract simple keywords from a query (lowercased, alphanumeric, stopword filtered)
 */
function extractKeywords(string $text): array {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9\s]/', ' ', $text);
    $tokens = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
    $stop = [
        'the','is','are','a','an','and','or','of','in','on','for','to','with','by','from','that','this','these','those','how','what','when','where','why','does','do','did','about','over','into','as','at','it','its','their','our','your','my','we','you','they','i'
    ];
    $keywords = [];
    foreach ($tokens as $t) {
        if (strlen($t) < 3) continue;
        if (in_array($t, $stop, true)) continue;
        $root = stemPorter($t);
        $keywords[$root] = true;
        foreach (synonymExpand($t) as $syn) {
            $keywords[stemPorter($syn)] = true;
        }
    }
    return array_keys($keywords);
}

/**
 * Score text by counting keyword occurrences
 */
function scoreByKeywordOverlap(string $text, array $keywords): int {
    if (empty($keywords)) return 0;
    // BM25-like scoring with simple term frequency and doc length normalization
    $tokens = preg_split('/\s+/', strtolower(preg_replace('/[^a-z0-9\s]/', ' ', $text)), -1, PREG_SPLIT_NO_EMPTY);
    $docLen = max(1, count($tokens));
    $avgDocLen = 200; // heuristic
    $k1 = 1.2; $b = 0.75;
    $tf = [];
    foreach ($tokens as $tk) {
        $root = stemPorter($tk);
        $tf[$root] = ($tf[$root] ?? 0) + 1;
    }
    $score = 0.0;
    foreach ($keywords as $k) {
        $f = $tf[$k] ?? 0;
        if ($f <= 0) continue;
        // no IDF (we don't have corpus stats); use 1.0 as placeholder
        $idf = 1.0;
        $norm = (1 - $b) + $b * ($docLen / $avgDocLen);
        $score += $idf * (($f * ($k1 + 1)) / ($f + $k1 * $norm));
    }
    return (int) round($score * 10);
}

/**
 * Minimal Porter stemmer (very small subset for speed)
 */
function stemPorter(string $word): string {
    // common suffix stripping (naive)
    $w = $word;
    $replacements = [
        '/(sses|ies)$/i' => 'ss',
        '/(ss)$/i' => 'ss',
        '/(s)$/i' => '',
        '/(ing)$/i' => '',
        '/(ed)$/i' => '',
        '/(ation|ization)$/i' => 'ate',
        '/(ation)$/i' => 'ate',
        '/(izer|iser)$/i' => 'ize',
        '/(ally)$/i' => 'al',
        '/(ically)$/i' => 'ic',
        '/(ness)$/i' => '',
        '/(ment)$/i' => '',
    ];
    foreach ($replacements as $pattern => $rep) {
        $w = preg_replace($pattern, $rep, $w);
    }
    if (strlen($w) <= 2) return $word;
    return $w;
}

/**
 * Tiny synonym expander for common SB terms
 */
function synonymExpand(string $term): array {
    static $map = [
        'microgravity' => ['weightlessness','low-gravity','spaceflight'],
        'spaceflight' => ['microgravity','space-travel','in-orbit'],
        'bone' => ['skeletal','osteogenic','osteoblast','osteoclast'],
        'plant' => ['flora','seedling','arabidopsis'],
        'bacteria' => ['microbe','microbial','bacterium'],
        'radiation' => ['ionizing','cosmic','irradiation'],
        'dna' => ['genome','genetic','chromosomal'],
        'muscle' => ['muscular','myocyte','atrophy'],
        'immune' => ['immunity','immunological','immuno'],
    ];
    $t = strtolower($term);
    return $map[$t] ?? [];
}

/**
 * Call local KG server to extract entities (graceful fallback if offline)
 */
function callLocalKGEntities(string $text): array {
    $url = getenv('KG_URL');
    if (!$url) { $url = 'http://127.0.0.1:8001/kg/entities'; }
    $payload = json_encode(['text' => $text], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($payload === false) return [];

    $ch = curl_init($url);
    if ($ch === false) return [];
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_TIMEOUT, 2);
    $resp = curl_exec($ch);
    if ($resp === false) {
        curl_close($ch);
        return [];
    }
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code !== 200) return [];
    $data = json_decode($resp, true);
    if (!is_array($data)) return [];
    $ents = $data['entities'] ?? [];
    return is_array($ents) ? $ents : [];
}

?>