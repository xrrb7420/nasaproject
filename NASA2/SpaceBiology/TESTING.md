<!-- TESTING.md — API usage examples -->

Assumes server is running with:

```
php -S localhost:8000 -t SpaceBiology
```

Use a cookie jar to persist session:

```
set CJ=tmp_cookies.txt
```

## Auth
Login (demo):
```
curl -i -c %CJ% -b %CJ% -X POST "http://localhost:8000/api/auth.php?action=login" \
  -d "email=astro@demo.test" -d "password=DemoPass123!"
```

Me:
```
curl -i -c %CJ% -b %CJ% "http://localhost:8000/api/auth.php?action=me"
```

Logout:
```
curl -i -c %CJ% -b %CJ% "http://localhost:8000/api/auth.php?action=logout"
```

## Search
```
curl -i "http://localhost:8000/api/search.php?q=space&per_page=10&page=1&year_start=2015&year_end=2022"
```

## Get publication
```
curl -i "http://localhost:8000/api/get_publication.php?id=1"
```

## Summary
Short summary by id:
```
curl -i "http://localhost:8000/api/summary.php?id=1&mode=short"
```
From raw text:
```
curl -i -X POST "http://localhost:8000/api/summary.php" -H "Content-Type: application/json" \
  -d "{\"text\":\"Microgravity affects plant development significantly...\",\"mode\":\"detailed\"}"
```

## Bookmarks
Add:
```
curl -i -c %CJ% -b %CJ% -X POST "http://localhost:8000/api/bookmark.php" -H "Content-Type: application/json" \
  -d "{\"publication_id\":1}"
```
List:
```
curl -i -c %CJ% -b %CJ% "http://localhost:8000/api/bookmark.php"
```
Remove:
```
curl -i -c %CJ% -b %CJ% -X DELETE "http://localhost:8000/api/bookmark.php?publication_id=1"
```

## Export
## OSDR Proxy
Search:
```
curl -i "http://localhost:8000/api/osdr_proxy.php?type=search&q=stem%20cells&page=1&per_page=10"
```
Dataset by id:
```
curl -i "http://localhost:8000/api/osdr_proxy.php?type=dataset&id=<DATASET_ID>"
```

## Feedback
```
curl -i -X POST "http://localhost:8000/api/feedback.php" -H "Content-Type: application/json" -d '{"message":"Great app!"}'
```

## Preferences
Save:
```
curl -i -c %CJ% -b %CJ% -X POST "http://localhost:8000/api/preferences.php" -H "Content-Type: application/json" -d '{"lang":"ar","theme":"dark"}'
```
Get:
```
curl -i -c %CJ% -b %CJ% "http://localhost:8000/api/preferences.php"
```

## History
```
curl -i -c %CJ% -b %CJ% "http://localhost:8000/api/history.php"
```

## Recommendations
```
curl -i -c %CJ% -b %CJ% "http://localhost:8000/api/recommendations.php"
```

## Notifications
List:
```
curl -i -c %CJ% -b %CJ% "http://localhost:8000/api/notifications.php"
```
Mark read:
```
curl -i -c %CJ% -b %CJ% -X POST "http://localhost:8000/api/notifications.php" -H "Content-Type: application/json" -d '{"id":1}'
```
```
curl -i "http://localhost:8000/api/export.php?q=plant&year_start=2015"
```

Expected JSON shapes are documented inline by each endpoint; errors return `{ error: string }` with appropriate HTTP status.


