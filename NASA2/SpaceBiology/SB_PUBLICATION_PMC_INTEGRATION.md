# 🔬 SB_publication_PMC AI Chatbot Integration

## Overview

This implementation creates an AI-powered chatbot that answers questions **exclusively** based on the **SB_publication_PMC dataset**. The system uses Hugging Face's Question Answering model (`deepset/roberta-base-squad2`) to provide accurate, contextual answers from your research publications.

## 🎯 Key Features

### ✅ Dataset-Focused Q&A
- **Only answers from SB_publication_PMC** - No external knowledge
- **Explicit "not found" responses** when information isn't in the dataset
- **Source citations** with PMC IDs for transparency
- **Relevance scoring** to find the most appropriate publications

### ✅ End-to-End Flow
1. **User enters question** → "What are the effects of microgravity on plants?"
2. **System searches SB_publication_PMC** → Finds relevant publications
3. **Context retrieval** → Extracts abstracts and metadata  
4. **Hugging Face API call** → Q&A model processes question + context
5. **Response with sources** → Answer + PMC ID citations

### ✅ Sample Dataset Included
- **5 realistic publications** covering key space biology topics
- **Complete metadata** (PMC ID, title, authors, journal, year, abstract, keywords)
- **Ready for testing** - works immediately
- **Easy replacement** - structured for your real dataset

## 📊 Sample Publications in Dataset

| PMC ID | Title | Research Area |
|--------|-------|---------------|
| PMC8234567 | Effects of Microgravity on Plant Cell Wall Development | Plant Biology |
| PMC8234568 | Bone Density Changes in Astronauts During Long-Duration Spaceflight | Human Physiology |
| PMC8234569 | Microbial Behavior and Antibiotic Resistance in Space Environment | Microbiology |
| PMC8234570 | Cardiovascular Deconditioning and Exercise Countermeasures | Cardiovascular Health |
| PMC8234571 | Radiation Effects on DNA Repair Mechanisms | Radiation Biology |

## 🔧 Implementation Details

### Core Functions

#### `getSB_publication_PMC_SampleData()`
```php
// Returns structured array of sample publications
// TODO: Replace with database queries to your real SB_publication_PMC table
```

#### `searchSB_publication_PMC($query)`
```php
// Searches publications using keyword matching and relevance scoring
// Returns array of relevant publications sorted by score
// TODO: Enhance with full-text search or vector similarity
```

#### `getContextFromSB_publication_PMC($query)`
```php
// Retrieves formatted context from relevant publications
// Combines title, authors, journal, abstract, and PMC ID
// Returns empty string if no relevant publications found
```

#### `generateSB_publication_PMC_Response($userMessage, $hfClient)`
```php
// Main response generator - handles the complete flow:
// 1. Search dataset for relevant context
// 2. Call Hugging Face Q&A model if context found
// 3. Return "not found" message if no relevant publications
// 4. Add source citations to responses
```

### Search Algorithm

The current implementation uses **keyword-based relevance scoring**:

```php
// High-value keywords (score +2)
$keywords = ['microgravity', 'bone', 'plant', 'cell', 'cardiovascular', 
             'radiation', 'DNA', 'antibiotic', 'bacteria', 'astronaut', 
             'spaceflight', 'ISS', 'space'];

// General word matching (score +1)
// Searches in title + abstract + keywords fields
```

**TODO for Production**: Replace with:
- Full-text search with TF-IDF scoring
- Vector embeddings for semantic similarity
- Database indexes for performance
- Fuzzy matching for typos

## 🧪 Testing Examples

### Questions That Should Work
```
✅ "What are the effects of microgravity on plants?"
   → Finds PMC8234567, answers about cell wall development

✅ "How does spaceflight affect bone density?"
   → Finds PMC8234568, answers about 1.5% monthly loss

✅ "What happens to bacteria in space?"
   → Finds PMC8234569, answers about biofilm formation

✅ "Tell me about radiation effects on DNA"
   → Finds PMC8234571, answers about repair mechanisms
```

### Questions That Should Return "Not Found"
```
❌ "What is quantum mechanics?"
   → "I couldn't find this information in SB_publication_PMC."

❌ "How do rockets work?"
   → "I couldn't find this information in SB_publication_PMC."
```

## 🔄 Replacing Sample Data with Real Dataset

### Step 1: Update Data Function
Replace `getSB_publication_PMC_SampleData()` with database queries:

```php
function getSB_publication_PMC_SampleData(): array {
    $pdo = get_pdo();
    $stmt = $pdo->query("
        SELECT pmc_id, title, authors, journal, year, abstract, keywords 
        FROM sb_publication_pmc 
        ORDER BY year DESC
    ");
    
    return ['publications' => $stmt->fetchAll()];
}
```

### Step 2: Database Schema
Ensure your table matches this structure:

```sql
CREATE TABLE sb_publication_pmc (
    id INT PRIMARY KEY AUTO_INCREMENT,
    pmc_id VARCHAR(20) UNIQUE NOT NULL,
    title TEXT NOT NULL,
    authors TEXT,
    journal VARCHAR(255),
    year INT,
    abstract TEXT,
    full_text LONGTEXT,
    keywords TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Add full-text search indexes
    FULLTEXT KEY ft_search (title, abstract, keywords, full_text)
);
```

### Step 3: Enhanced Search
Replace simple keyword matching with database search:

```php
function searchSB_publication_PMC(string $query): array {
    $pdo = get_pdo();
    
    // Use MySQL full-text search
    $stmt = $pdo->prepare("
        SELECT *, MATCH(title, abstract, keywords) AGAINST(? IN NATURAL LANGUAGE MODE) as relevance
        FROM sb_publication_pmc 
        WHERE MATCH(title, abstract, keywords) AGAINST(? IN NATURAL LANGUAGE MODE)
        ORDER BY relevance DESC 
        LIMIT 5
    ");
    
    $stmt->execute([$query, $query]);
    return $stmt->fetchAll();
}
```

## 🎨 Frontend Integration

### Updated Chat Interface
- **Header**: "🔬 SB_publication_PMC AI"
- **Welcome message**: Explains dataset-only responses
- **Suggestions**: Space biology research questions
- **Placeholder**: "Ask about SB_publication_PMC research..."

### Model Selection
- **Auto mode**: Uses SB_publication_PMC Q&A (default)
- **Q&A mode**: Direct dataset search + Hugging Face
- **Summarization**: Summarizes relevant publication abstracts
- **Generation**: Falls back to dataset-based responses

## 📋 Commands Available

| Command | Function | Example Response |
|---------|----------|------------------|
| `/help` | Show usage instructions | Lists available features and examples |
| `/topics` | List available research topics | Shows all publications in dataset |
| `/models` | Show AI model information | Explains Hugging Face models used |

## 🔍 Response Format

### Successful Q&A Response
```
[AI-generated answer based on context]

Sources from SB_publication_PMC:
• Effects of Microgravity on Plant Cell Wall Development (PMC8234567)
• Bone Density Changes in Astronauts During Long-Duration Spaceflight (PMC8234568)
```

### Not Found Response
```
I couldn't find this information in SB_publication_PMC.
```

## 🚀 Testing Your Integration

### 1. Command Line Test
```bash
cd SpaceBiology
php test_SB_publication_PMC.php
```

### 2. Browser Test
1. Start XAMPP
2. Go to: `http://localhost/NASA2/SpaceBiology/frontend/dashboard.html`
3. Click chat button
4. Try sample questions:
   - "What are the effects of microgravity on plants?"
   - "How does spaceflight affect bone density?"
   - "/topics"

### 3. Expected Results
- ✅ Questions about sample topics return detailed answers
- ✅ Responses include PMC ID citations
- ✅ Irrelevant questions return "not found" message
- ✅ Commands show dataset information

## 🔧 Production Deployment

### Performance Optimization
1. **Database Indexes**: Add full-text search indexes
2. **Caching**: Cache frequent queries and responses
3. **API Limits**: Monitor Hugging Face usage
4. **Response Time**: Optimize search algorithms

### Security Considerations
1. **Input Validation**: Sanitize user queries
2. **Rate Limiting**: Prevent API abuse
3. **Error Handling**: Don't expose internal errors
4. **API Token**: Move to environment variables

### Monitoring
1. **Query Analytics**: Track most common questions
2. **Response Quality**: Monitor "not found" rates
3. **Performance**: Log response times
4. **Usage Patterns**: Analyze user behavior

## 🎯 Future Enhancements

### Advanced Search
- **Semantic Search**: Use vector embeddings for better relevance
- **Multi-field Weighting**: Prioritize title matches over keywords
- **Fuzzy Matching**: Handle typos and variations
- **Query Expansion**: Add synonyms and related terms

### Response Quality
- **Answer Confidence**: Score answer quality
- **Multi-source Synthesis**: Combine information from multiple papers
- **Citation Formatting**: Proper academic citation format
- **Abstract Highlighting**: Show relevant text snippets

### User Experience
- **Query Suggestions**: Auto-complete based on dataset
- **Related Questions**: Suggest follow-up questions
- **Publication Browser**: Browse dataset directly
- **Export Functionality**: Save responses and citations

---

## ✅ Integration Complete!

Your SB_publication_PMC chatbot is now fully functional with:

- ✅ **Dataset-only responses** - No external knowledge contamination
- ✅ **Source transparency** - All answers cite PMC IDs
- ✅ **Explicit boundaries** - Clear "not found" messages
- ✅ **Sample data included** - Ready for immediate testing
- ✅ **Easy data replacement** - Structured for your real dataset
- ✅ **End-to-end flow** - Complete question → search → API → response

**🚀 Ready to test with your real SB_publication_PMC dataset!**
