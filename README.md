# Eneba-style marketplace

A digital game-key marketplace: browse and filter a store, typo-tolerant search, compare offers from several sellers, cart, simulated checkout that delivers a key, accounts and order history.

**Stack:** React + TypeScript (Vite) · PHP 8 REST API (no framework) · MySQL · deployed as Vercel (frontend) + PHP host (API).

```
backend/    PHP API       public/index.php (all routes) · src/ · database/ · bin/seed.php · tests/
frontend/   React app     src/pages · src/components · src/styles.css (theme tokens)
DECISIONS.md   every scope/design decision and its trade-off
docs/EXPLAIN.md   code walkthrough and interview Q&A
docs/AI_USAGE.md  how AI was used
```

## Run locally (XAMPP, Windows)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel (Apache is not required for the API below, MySQL is).
2. Open http://localhost/phpmyadmin → **New** → create a database named `eneba` with collation `utf8mb4_unicode_ci`.
3. Select it → **Import** → choose `backend/database/eneba.sql` → Go. (Or from a terminal: `C:\xampp\php\php.exe bin\seed.php` inside `backend`.)
4. Start the API (inside `backend`):
   ```
   C:\xampp\php\php.exe -S localhost:8000 -t public public/index.php
   ```
   Check http://localhost:8000/api/health → `{"status":"ok"}`.
   If your MySQL has a root password, copy `config.local.php.example` to `config.local.php` and fill it in.
5. Start the frontend (inside `frontend`):
   ```
   npm install
   npm run dev
   ```
   Open http://localhost:5173.

**Try it:** search `cyberpnk` (typo), sign up, add an offer, pay with card `4242 4242 4242 4242` (any future date, any CVC). `4000 0000 0000 0002` shows a declined card.

## Tests
```
php backend/tests/search_test.php            # 21 search cases
DB_DRIVER=sqlite DB_PATH=/tmp/t.sqlite php backend/bin/seed.php
DB_DRIVER=sqlite DB_PATH=/tmp/t.sqlite php -S 127.0.0.1:8000 -t backend/public backend/public/index.php &
backend/tests/api_smoke.sh http://127.0.0.1:8000   # 40 end-to-end API checks (bash + curl + python3)
```
The API tests run on a SQLite stand-in (same queries, `DB_DRIVER=sqlite`); production uses MySQL.

## Deploy
**API (PHP host with MySQL, e.g. a free cPanel-style host):** create a MySQL DB → import `backend/database/eneba.sql` in phpMyAdmin → upload the `backend/` folder → copy `config.local.php.example` to `config.local.php` and fill DB credentials, a random `jwt_secret`, and `cors_origin` = your Vercel URL → open `https://your-host/.../api/health`. (A `Dockerfile` is included for container hosts such as Render, which need an external MySQL.)

**Frontend (Vercel):** import the GitHub repo, set **Root Directory** = `frontend`, add env var `VITE_API_URL` = your API's base URL (the part before `/api`, no trailing slash), deploy. `vercel.json` makes deep links like `/product/...` work.

## API
| Method | Path | Notes |
|---|---|---|
| GET | `/api/products?q=&platform=&region=&genre=&min_price=&max_price=&sort=&page=` | store + search |
| GET | `/api/products/{slug}` | details + all seller offers |
| GET | `/api/filters`, `/api/search/suggest?q=` | facets, header dropdown |
| GET | `/api/home/{banners,best-sellers,deals,new-releases,gift-cards}` | one endpoint per homepage block |
| POST | `/api/auth/register`, `/api/auth/login` · GET `/api/auth/me` | JWT |
| POST | `/api/cart/validate` | true prices + stock for a cart |
| POST | `/api/checkout` 🔒 | transaction: order → keys → payment |
| GET | `/api/orders`, `/api/orders/{id}` 🔒 | history with keys |
