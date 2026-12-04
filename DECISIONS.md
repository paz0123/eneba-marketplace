# Decisions log

Every scope or design decision, with the reason. The assignment says "you decide the scope and you will have to justify it", so this file is the justification.

## Step 1: Foundation

| # | Decision | Why | Trade-off we accept |
|---|----------|-----|---------------------|
| 1 | Backend in **plain PHP 8.3, no Composer packages** | Zero install steps, every line is explainable, and the brief allows PHP | We write a small router ourselves instead of using Slim or Laravel |
| 2 | **SQLite** via PDO | No server to run, the DB is one file, and the seed script rebuilds it in under a second. Free tiers need no managed DB | Single-writer. Fine for a demo, and the schema is portable SQL if we move to Postgres |
| 3 | **Money as integer cents** | Floats cannot represent 0.1 exactly. Every price bug in history started here | Must divide by 100 when displaying |
| 4 | **Price lives on `offers`, not `products`** | A marketplace sells the same product from many sellers. This is the core of the product page | Catalog "from price" needs a MIN() over offers |
| 5 | **Region lives on the offer** | Keys are region-locked and sellers differ, so filtering by region filters offers | Catalog query joins offers |
| 6 | **Keys are rows in `game_keys`**, stock = unsold keys | Selling a key is one UPDATE inside a transaction, so two buyers never get the same key | One row per key, so more storage |
| 7 | Order items **copy the price** | Later price changes must never rewrite order history | Slight duplication |
| 8 | Homepage banners in their **own table** | Brief: "nothing hardcoded in the frontend". Best sellers and Deals are computed from products and offers by their own endpoints | Three small endpoints instead of one big one |
| 9 | **Deterministic seed** (`mt_srand(42)`) | Reproducible bugs and demos | Data looks "random but fixed" |
| 10 | Covers are **a hue per product**, painted by the frontend | No network here to fetch real art, and no copyright risk | Less pretty than real covers. Could add an image URL column later |

## Planned (not built yet)

- Cart kept **client-side** (localStorage) for guests. The server re-validates every price and stock at checkout.
- Auth: email and password with `password_hash()`, session token in an httpOnly cookie.
- Search: normalised title plus trigram similarity in PHP, so it tolerates typos and partial names.
- Payment: simulated provider behind an interface, so Stripe test mode could replace it.
- Out of scope on purpose: wishlists, reviews, i18n, seller dashboards.
