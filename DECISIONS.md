# Decisions log

Every scope or design decision, with the reason. The brief says "you decide the scope and you will have to justify it", so this file is the justification.

## Stack (given)
React + TypeScript (Vite) on Vercel · plain PHP 8 API · MySQL · Git/GitHub.

## Architecture

| # | Decision | Why | Trade-off we accept |
|---|----------|-----|---------------------|
| 1 | **PHP with no Composer packages**, tiny hand-written router, JWT and autoloader | Zero install steps on XAMPP and on cheap shared hosting. Every line is explainable | We maintain ~100 lines a framework would give us |
| 2 | **MySQL via PDO prepared statements** (`ATTR_EMULATE_PREPARES=false`) | Required stack. Real prepared statements make SQL injection structurally impossible | None worth noting |
| 3 | **Money as integer cents** | Floats cannot represent 0.1 exactly | Divide by 100 only when displaying |
| 4 | **Price and region live on `offers`, not `products`** | A marketplace sells one product from many sellers. Keys are region-locked | The catalog shows "from" = the cheapest matching offer |
| 5 | **One row per key in `game_keys`**, stock = unsold keys | Selling a key is one guarded UPDATE, so two buyers can never get the same key | One row per key |
| 6 | **Order items copy the price** | Later price changes must not rewrite history | Slight duplication |
| 7 | **REST, one endpoint per homepage block** (`/api/home/banners`, `best-sellers`, `deals`, `new-releases`, `gift-cards`) | Brief: each block gets content from its own service and the frontend hardcodes nothing. Each block loads, fails and retries independently | 5 small requests on the homepage |
| 8 | **Filter options come from the API** (`/api/filters`) | No hardcoded platform/region/genre lists in the UI | One extra request |
| 9 | **Store and Search are the same endpoint** (`/api/products?q=`) | Search is "the store with a query", so filters and sorting work on search results for free | |

## Search (the feature we went deep on)
Search needs typo and partial-name tolerance but no search engine. `Search::score()` tries, in order: whole query inside the title → every query word matches some word (exact, **prefix**, or within an **edit distance** that grows with word length; swapped letters count as one edit) → space-insensitive containment (`godofwar`) → trigram overlap. Platform and publisher words are searchable too (`steam gift`). Tested by `backend/tests/search_test.php` (21 cases).
Trade-off: scoring runs in PHP over all in-stock offers per request. Perfectly fine for thousands of products. Beyond that we would move to MySQL FULLTEXT or Meilisearch/Elasticsearch.

## Auth
Email + password. `password_hash()` (bcrypt, per-user salt). Login errors are identical for "unknown email" and "wrong password".
**Bearer JWT in localStorage, not a cookie**: the frontend (Vercel) and API (PHP host) are on different domains, and cross-site cookies are fragile (SameSite/third-party-cookie blocking). Trade-off: a token in localStorage is readable by injected JavaScript (XSS); React escapes output by default and we render no raw HTML, which is the mitigation. A production system would use httpOnly cookies on a shared parent domain.

## Cart and checkout
- Cart lives in the **browser as `{offer_id, qty}` only**. Prices are never stored client-side; `POST /api/cart/validate` returns the true price and stock. Guests can fill a cart, sign-in is required at checkout.
- `POST /api/checkout` ignores any price the browser sends, and runs **one DB transaction**: create order → reserve one unsold key per unit → charge → commit. Decline or any error → rollback, keys released (tested).
- Key reservation: `SELECT … FOR UPDATE` + `UPDATE … WHERE order_item_id IS NULL` (check `rowCount()==1`) so concurrent buyers cannot get the same key. Carts are processed in offer-id order so two checkouts can never deadlock.
- **Payment is simulated** behind a `PaymentProvider` interface (Luhn check, expiry, CVC; `4242…` approves, `4000 0000 0000 0002` declines). Card data is validated and discarded, never stored. Swapping in Stripe test mode means one new class.
- Limits: max 5 per line, 20 lines per cart.

## Styling
Eneba-inspired dark purple theme, all colors/radii/spacing as CSS variables at the top of `styles.css`. Covers are generated gradients (a hue per product) because we have no licensed artwork. **Colors and spacing were set from memory of eneba.com, not measured from the design reference: adjust the tokens to match.**

## Deliberately out of scope
Wishlists, reviews, i18n/currencies, seller dashboards, email delivery, rate limiting, refresh tokens. The brief says depth beats breadth, so the effort went into search, offer comparison and a safe checkout.
