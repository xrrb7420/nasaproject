# 🚀 Space Biology AI Chatbot - Setup Guide

## Overview

This chatbot integrates **Hugging Face Inference API** into your Space Biology Knowledge Engine, providing AI-powered responses for:

- **Question Answering** about NASA missions and space biology
- **Text Summarization** of space-related content  
- **General Conversation** capabilities
- **Modular Design** for easy model switching

## 🔧 Installation & Setup

### 1. Prerequisites

- **XAMPP** or similar PHP/MySQL environment
- **PHP 8.0+** with cURL extension enabled
- **MySQL 5.7+** or **MariaDB 10.3+**
- **Internet connection** for Hugging Face API calls

### 2. Database Setup

Run the enhanced schema to support AI chat logging:

```sql
-- Update your existing chat_logs table or run the full schema.sql
ALTER TABLE chat_logs 
ADD COLUMN user_id INT UNSIGNED NULL,
ADD COLUMN model_used VARCHAR(50) DEFAULT 'auto',
ADD COLUMN response_time_ms INT UNSIGNED NULL,
ADD COLUMN tokens_used INT UNSIGNED NULL,
ADD COLUMN session_id VARCHAR(100) NULL,
ADD KEY idx_chat_user_time (user_id, created_at),
ADD KEY idx_chat_model (model_used);
```

### 3. Configuration

The Hugging Face API token is already configured in `config.php`:

```php
// Hugging Face API Configuration
define('HUGGINGFACE_API_TOKEN', 'YOUR_HUGGINGFACE_TOKEN_HERE');
define('HUGGINGFACE_API_BASE', 'https://api-inference.huggingface.co/models/');

// Available models configuration
$HUGGINGFACE_MODELS = [
    'qa' => 'deepset/roberta-base-squad2',
    'summarization' => 'facebook/bart-large-cnn',
    'text_generation' => 'microsoft/DialoGPT-medium'
];
```

**🔒 Security Note**: In production, move the API token to environment variables or a secure config file outside the web root.

### 4. File Structure

```
SpaceBiology/
├── api/
│   └── chatbot.php          # Enhanced AI chatbot endpoint
├── config.php               # HuggingFace client & sample data
├── frontend/
│   ├── dashboard.html       # Enhanced chat UI
│   └── assets/
│       └── css/
│           └── style.css    # Enhanced chat styling
└── sql/
    └── schema.sql          # Updated database schema
```

## 🤖 AI Models & Features

### Available Models

1. **Auto Mode** (Default)
   - Automatically selects the best model based on user input
   - Detects questions, summarization requests, and general conversation

2. **Q&A Model** (`deepset/roberta-base-squad2`)
   - Answers questions using NASA mission context
   - Best for: "What is the ISS?", "How do Mars rovers work?"

3. **Summarization** (`facebook/bart-large-cnn`)
   - Summarizes space-related content
   - Best for: "Summarize Apollo program", "Brief overview of space biology"

4. **Text Generation** (`microsoft/DialoGPT-medium`)
   - General conversation capabilities
   - Best for: Casual chat and follow-up questions

### Sample Data Topics

The system includes comprehensive sample data about:

- **Apollo Program** - Moon missions and lunar exploration
- **International Space Station (ISS)** - Orbital research laboratory
- **Mars Rovers** - Robotic exploration of the Red Planet
- **Space Biology** - Life sciences research in space
- **Artemis Program** - Future lunar missions
- **General NASA** - Space exploration overview

## 💬 Usage Examples

### Basic Questions
```
User: "What is the International Space Station?"
AI: [Uses Q&A model with ISS context data]

User: "Tell me about Mars rovers"
AI: [Uses Q&A model with Mars rover context data]
```

### Summarization Requests
```
User: "Summarize the Apollo program"
AI: [Uses summarization model with Apollo context]

User: "Give me a brief overview of space biology"
AI: [Uses summarization model with space biology context]
```

### Commands
```
User: "/help"
AI: [Shows available commands and examples]

User: "/topics"
AI: [Lists available discussion topics]

User: "/models"
AI: [Shows information about AI models]

User: "/summarize Apollo missions"
AI: [Summarizes Apollo program content]
```

## 🎨 Frontend Features

### Enhanced Chat Interface

- **Smart Model Selection** - Dropdown to choose AI model
- **Response Length Control** - Adjust token limits (100-200)
- **Suggestion Buttons** - Quick-start conversation prompts
- **Loading Indicators** - Visual feedback during API calls
- **Message Formatting** - Support for line breaks and emojis
- **Dark Mode Support** - Matches your theme preferences
- **Mobile Responsive** - Works on all device sizes

### Settings Panel

Access via the ⚙️ button in the chat header:
- Choose specific AI model or keep "Auto"
- Adjust response length (Short/Medium/Long)
- Settings persist during the session

## 🔄 Modular Design

### Easy Model Switching

To add new models or switch existing ones:

1. **Update config.php**:
```php
$HUGGINGFACE_MODELS = [
    'qa' => 'your-new-qa-model',
    'summarization' => 'your-new-summary-model',
    'custom_model' => 'your-custom-model'
];
```

2. **Update chatbot.php** to handle new model types:
```php
case 'custom_model':
    return $hfClient->customModelMethod($message);
```

### Replace Sample Data

To use your own data instead of sample NASA content:

1. **Update `getSampleNASAData()` function** in `config.php`
2. **Replace with database queries**:
```php
function getSampleNASAData(): array {
    $pdo = get_pdo();
    $stmt = $pdo->query("SELECT content FROM your_content_table");
    return $stmt->fetchAll();
}
```

3. **Update topic detection** in `getSampleContentForTopic()`

## 🧪 Testing

### Test the Integration

1. **Start your XAMPP server**
2. **Navigate to** `http://localhost/NASA2/SpaceBiology/frontend/dashboard.html`
3. **Click the chat button** (bottom-right floating button)
4. **Try these test messages**:

```
"What is the ISS?"
"Tell me about Mars rovers"
"Summarize space biology research"
"/help"
"/topics"
```

### Expected Behavior

- **Questions** should trigger the Q&A model with relevant context
- **Summary requests** should use the summarization model
- **Commands** should return formatted help text
- **General messages** should use text generation
- **Model selection** should work from the settings panel

## 🐛 Troubleshooting

### Common Issues

1. **"Bot is sleeping 😴"**
   - Check internet connection
   - Verify Hugging Face API token
   - Check PHP error logs

2. **Database errors**
   - Ensure chat_logs table has new columns
   - Check MySQL connection in config.php
   - Verify database permissions

3. **API timeout errors**
   - Hugging Face models may need "warm-up" time
   - Try again after 30 seconds
   - Check API rate limits

### Debug Mode

Enable debug output by checking browser console and PHP error logs:

```php
// In chatbot.php, the debug info is included in error responses
'debug' => $e->getMessage() // Remove this in production
```

## 🚀 Production Deployment

### Security Checklist

- [ ] Move API token to environment variables
- [ ] Remove debug output from error responses
- [ ] Enable HTTPS for API calls
- [ ] Set up proper CORS headers
- [ ] Configure rate limiting
- [ ] Monitor API usage and costs

### Performance Optimization

- [ ] Implement response caching for common queries
- [ ] Add request queuing for high traffic
- [ ] Monitor response times and optimize
- [ ] Consider using faster models for real-time chat

## 📊 Monitoring & Analytics

The enhanced chat logging captures:

- **User messages** and **AI responses**
- **Model used** for each response
- **Response times** (can be implemented)
- **Token usage** (can be tracked)
- **Session information** for analytics

Query chat analytics:

```sql
-- Most used models
SELECT model_used, COUNT(*) as usage_count 
FROM chat_logs 
GROUP BY model_used 
ORDER BY usage_count DESC;

-- Average response patterns
SELECT DATE(created_at) as date, COUNT(*) as messages
FROM chat_logs 
GROUP BY DATE(created_at)
ORDER BY date DESC;
```

## 🎯 Next Steps

### Potential Enhancements

1. **Custom Model Training**
   - Train models on your specific space biology data
   - Fine-tune for domain-specific terminology

2. **Advanced Features**
   - Voice input/output capabilities
   - Image analysis for space imagery
   - Multi-language support

3. **Integration Improvements**
   - Connect to real publication database
   - Implement semantic search across documents
   - Add citation tracking for AI responses

4. **User Experience**
   - Conversation history persistence
   - User feedback collection
   - Personalized responses based on user interests

---

**🎉 Your AI-powered Space Biology chatbot is now ready!** 

The system provides immediate functionality with sample data and can be easily extended with your real content and custom models.

