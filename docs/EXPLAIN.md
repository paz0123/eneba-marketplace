# Explain the code (interview prep)

Read this after submitting. Each section: what it does, where it lives, why.

## 1. One request, end to end
Browser → `fetch('/api/products?q=cyberpnk')` (`frontend/src/api.ts`) → Apache/PHP runs `backend/public/index.php` (every URL is rewritten there by `.htaccess`) → `Router` matches the path → `CatalogController::list` → `Catalog::products` runs SQL → `Search::score` ranks → JSON back → React renders `ProductCard`s.
Errors travel as `HttpException(status, message)`; `index.php` turns them into JSON `{error, details}` with the right status code. Unknown errors are logged and shown as a generic 500 so internals never leak.

## 2. The data model (`backend/database/schema.mysql.sql`)
`products` (the thing) → `offers` (seller + region + price) → `game_keys` (one row per key). `orders` → `order_items` (one per unit, price copied) and each sold key points to its order item.
- Why no price on `products`? Because a marketplace has many sellers per product; the price belongs to the offer.
- Why integer cents? Floats cannot store 0.1 exactly.
- Stock = number of keys with `order_item_id IS NULL`.

## 3. Search (`backend/src/Search.php`)
Four steps, first hit wins: (1) the query is a substring of the title; (2) every query word matches some word: exact, prefix (`eld`→`elden`), or small edit distance (`cyberpnk`); allowed typos grow with word length (≤3 letters: 0, ≤6: 1, longer: 2); swapped letters cost 1 (Damerau-Levenshtein); (3) space-insensitive (`godofwar`); (4) trigram overlap for scrambled input.
Why not a search engine? A few thousand products fit in memory per request; zero infrastructure. Scaling answer: MySQL FULLTEXT, then Meilisearch/Elasticsearch.

## 4. Homepage "nothing hardcoded"
`Home.tsx` only lays out blocks. Each `ProductSection` fetches its own endpoint (`HomeController`: banners, best-sellers, deals, new-releases, gift-cards). Banners come from a table. Best sellers use `products.sales_count`, which checkout increments, so the ranking is live.

## 5. Auth (`Jwt.php`, `Auth.php`, `AuthController.php`, `frontend/src/auth.tsx`)
Register: validate → `password_hash` → insert → return a JWT. Login: `password_verify`. JWT = `base64(header).base64(payload).HMAC-SHA256(secret)`; the server stores nothing and only checks the signature and expiry. Frontend keeps the token in localStorage and sends `Authorization: Bearer …`. `Protected.tsx` redirects signed-out users to `/login`, and the backend independently enforces it with `Auth::require` (never trust the UI alone).

## 6. Checkout (`OrderController::checkout`), the part to know best
1. Auth required. 2. Cart normalised and **re-priced from the DB** (browser prices ignored). 3. `BEGIN`. 4. Insert order. 5. For each unit: insert order item, claim one key (`SELECT … FOR UPDATE` then `UPDATE … WHERE order_item_id IS NULL`, `rowCount()==1`). 6. Charge via `PaymentProvider`. 7. Bump `sales_count`. 8. `COMMIT`. Any failure → `ROLLBACK`: the order disappears and keys are free again.
Concurrency: two buyers racing for the last key can never both get it, because the UPDATE only succeeds if the key is still unsold. `FOR UPDATE` is needed on MySQL because REPEATABLE READ otherwise re-reads a stale snapshot. Carts are sorted by offer id so concurrent checkouts lock in the same order (no deadlocks).

## 7. Frontend patterns
- State in the URL for the Store (`useSearchParams`): shareable, back button works.
- `useApi` hook: fetch + loading/error + cancels stale requests (`AbortController`).
- Cart context stores only `{offer_id, qty}`; `useCartLines` asks the server for true prices.
- Theme = CSS variables in `styles.css`.

## Likely questions
- **Why PHP without a framework?** Zero dependencies, easy to host, every line explainable; trade-off is writing a router/JWT ourselves (~100 lines). Would use Laravel/Slim in a team.
- **SQL injection?** Only prepared statements with bound values; the only dynamic SQL is placeholder lists (`?,?,?`), never user text.
- **XSS?** React escapes by default; no `dangerouslySetInnerHTML`.
- **Why JWT in localStorage?** Different domains for frontend and API make cookies fragile; known XSS trade-off, see DECISIONS.md.
- **What if two people buy the last key?** See section 6.
- **Is payment real?** No: simulated provider behind an interface; card data validated (Luhn, expiry, CVC) and discarded. Stripe test mode = one new class.
- **What would you do with more time?** Rate limiting, httpOnly cookies, real images, FULLTEXT/Meilisearch, email delivery, seller accounts, automated frontend tests, pagination in SQL for very large catalogs.
- **What are the weak points?** Search scoring and catalog grouping run in PHP (fine at this scale), colors approximated from memory, tests ran on a SQLite stand-in in the sandbox.
