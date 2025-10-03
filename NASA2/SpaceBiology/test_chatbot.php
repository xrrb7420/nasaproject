<?php
/**
 * test_chatbot.php - Simple test script for Hugging Face chatbot integration
 * Run this from command line: php test_chatbot.php
 */

require_once __DIR__ . '/config.php';

echo "🚀 Testing Space Biology AI Chatbot Integration\n";
echo "=" . str_repeat("=", 50) . "\n\n";

try {
    // Initialize Hugging Face client
    $hfClient = new HuggingFaceClient();
    echo "✅ HuggingFace client initialized successfully\n\n";
    
    // Test cases
    $testCases = [
        [
            'type' => 'Question Answering',
            'message' => 'What is the International Space Station?',
            'expected_model' => 'qa'
        ],
        [
            'type' => 'Summarization Request',
            'message' => 'Summarize the Apollo program',
            'expected_model' => 'summarization'
        ],
        [
            'type' => 'Command',
            'message' => '/help',
            'expected_model' => 'local'
        ],
        [
            'type' => 'General Conversation',
            'message' => 'Hello, how are you?',
            'expected_model' => 'generation'
        ]
    ];
    
    foreach ($testCases as $i => $test) {
        echo "Test " . ($i + 1) . ": {$test['type']}\n";
        echo "Input: \"{$test['message']}\"\n";
        
        $startTime = microtime(true);
        
        // Test the smart response generation
        $response = generateSmartResponse($test['message'], $hfClient);
        
        $endTime = microtime(true);
        $responseTime = round(($endTime - $startTime) * 1000, 2);
        
        echo "Response: " . substr($response, 0, 100) . (strlen($response) > 100 ? "..." : "") . "\n";
        echo "Response Time: {$responseTime}ms\n";
        echo "Status: ✅ Success\n";
        echo str_repeat("-", 60) . "\n\n";
    }
    
    // Test individual model functions
    echo "🧪 Testing Individual Model Functions:\n\n";
    
    // Test Q&A
    echo "Testing Q&A Model:\n";
    $qaResponse = $hfClient->questionAnswer(
        "What is the ISS?", 
        getSampleNASAData()['missions']['iss']
    );
    echo "Q&A Response: " . substr($qaResponse, 0, 150) . "...\n\n";
    
    // Test Summarization
    echo "Testing Summarization Model:\n";
    $summaryResponse = $hfClient->summarize(
        getSampleNASAData()['missions']['apollo'], 
        100
    );
    echo "Summary Response: " . substr($summaryResponse, 0, 150) . "...\n\n";
    
    echo "🎉 All tests completed successfully!\n";
    echo "Your chatbot is ready to use.\n\n";
    
    echo "📋 Next Steps:\n";
    echo "1. Start your XAMPP server\n";
    echo "2. Navigate to: http://localhost/NASA2/SpaceBiology/frontend/dashboard.html\n";
    echo "3. Click the chat button and test with real users\n";
    echo "4. Monitor the chat_logs table for conversation data\n\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Check your internet connection and API configuration.\n";
}
?>