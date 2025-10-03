<!-- README.md — Space Biology Knowledge Engine -->

# Space Biology Knowledge Engine (PHP + MySQL)

Minimal MVP to search, view, summarize (local extractive), bookmark, and export space biology publications.

## Tech
- PHP 8+
- MySQL 8+ (DB name: `nasa`)
- PDO with prepared statements, UTF8MB4
- Bootstrap 5, vanilla JS

## Setup
1) Create database and tables
```sql
SOURCE sql/schema.sql;
```

2) Seed with demo data (10 publications + 2 users)
```sql
SOURCE sql/seed.sql;
```

3) Create limited DB user (provided in schema/seed as well)
```sql
CREATE USER IF NOT EXISTS 'nasa_user'@'%' IDENTIFIED BY 'ChangeMe_StrongPassword123!';
GRANT SELECT, INSERT, UPDATE, DELETE ON `nasa`.* TO 'nasa_user'@'%';
FLUSH PRIVILEGES;
```

4) Configure environment
Copy `.env.example` to `.env` and adjust as needed:
```
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nasa
DB_USER=nasa_user
DB_PASS=ChangeMe_StrongPassword123!
APP_ENV=local
APP_DEBUG=true
SESSION_NAME=sbke_session
LOG_PATH=logs/app.log
```

5) Start local server
```
php -S localhost:8000 -t SpaceBiology
```

Open `http://localhost:8000/frontend/index.html`.

## Demo credentials
- Email: `astro@demo.test`  Password: `DemoPass123!`
- Email: `bio@demo.test`    Password: `DemoPass123!`

## Features
- Full-text search with filters (year, author, keyword)
- Publication details with related suggestions
- Local extractive summarizer (no external AI calls)
- Bookmarks (session auth)
- CSV export of current search
- Simple knowledge graph and charts (per year, keyword frequency)
- NASA OSDR integration via backend proxy with MySQL cache
- Chatbot widget (dummy reply) with chat_logs
- Feedback, FAQs (admin token), Preferences (lang/theme), History, Recommendations, Notifications

## Notes
- For production, lock down CORS in `api/cors.php` and enable HTTPS-only cookies in `config.php`.
- FUTURE: Replace `api/summary.php` local summarizer with OpenAI/other provider.
- Admin token: set `ADMIN_TOKEN=...` in `.env` for `api/faqs.php` admin operations.


