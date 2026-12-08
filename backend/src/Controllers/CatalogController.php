<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Catalog;
use App\Database;
use App\HttpException;
use App\Request;

/** Store, search and product page. */
final class CatalogController
{
    /** GET /api/filters: the filter options come from the DATA, so the UI never hardcodes them. */
    public function filters(Request $req): array
    {
        $items = Catalog::products(Database::connect());
        $platforms = $genres = $regions = [];
        $min = PHP_INT_MAX;
        $max = 0;
        foreach ($items as $p) {
            $platforms[$p['platform']] = ($platforms[$p['platform']] ?? 0) + 1;
            $genres[$p['genre']] = ($genres[$p['genre']] ?? 0) + 1;
            foreach ($p['regions'] as $r) {
                $regions[$r] = ($regions[$r] ?? 0) + 1;
            }
            $min = min($min, $p['price_cents']);
            $max = max($max, $p['price_cents']);
        }
        $toList = static function (array $counts): array {
            arsort($counts);
            $out = [];
            foreach ($counts as $name => $n) {
                $out[] = ['name' => (string) $name, 'count' => $n];
            }
            return $out;
        };
        return [
            'platforms' => $toList($platforms),
            'genres' => $toList($genres),
            'regions' => $toList($regions),
            'price_min_cents' => $items ? $min : 0,
            'price_max_cents' => $items ? $max : 0,
            'sorts' => [
                ['value' => 'popular', 'label' => 'Bestsellers'],
                ['value' => 'relevance', 'label' => 'Best match'],
                ['value' => 'price_asc', 'label' => 'Price: low to high'],
                ['value' => 'price_desc', 'label' => 'Price: high to low'],
                ['value' => 'discount', 'label' => 'Biggest discount'],
                ['value' => 'rating', 'label' => 'Top rated'],
                ['value' => 'newest', 'label' => 'Newest'],
            ],
        ];
    }

    /**
     * GET /api/products?q=&platform=Steam,Xbox&region=GLOBAL&genre=RPG&min_price=5&max_price=40&sort=&page=&per_page=
     * One endpoint for both the Store and Search results: search is just the Store with q set.
     */
    public function list(Request $req): array
    {
        $q = $req->query;
        $csv = static fn(string $k): array => array_values(array_filter(array_map('trim', explode(',', (string) ($q[$k] ?? '')))));
        $toCents = static fn($v): ?int => ($v === null || $v === '' || !is_numeric($v)) ? null : (int) round(((float) $v) * 100);

        $search = trim((string) ($q['q'] ?? ''));
        $items = Catalog::products(Database::connect(), [
            'platforms' => $csv('platform'),
            'regions' => $csv('region'),
            'genres' => $csv('genre'),
            'min_cents' => $toCents($q['min_price'] ?? null),
            'max_cents' => $toCents($q['max_price'] ?? null),
            'q' => mb_substr($search, 0, 80),
        ]);

        $sort = (string) ($q['sort'] ?? '');
        if ($sort === '' || ($sort === 'relevance' && $search === '')) {
            $sort = $search !== '' ? 'relevance' : 'popular';
        }
        $items = Catalog::sort($items, $sort);

        $perPage = max(1, min(60, (int) ($q['per_page'] ?? 24)));
        $total = count($items);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($pages, (int) ($q['page'] ?? 1)));

        return [
            'items' => array_map([Catalog::class, 'publicView'], array_slice($items, ($page - 1) * $perPage, $perPage)),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $perPage,
            'sort' => $sort,
            'query' => $search,
        ];
    }

    /** GET /api/search/suggest?q=: tiny, fast list for the header dropdown. */
    public function suggest(Request $req): array
    {
        $search = trim((string) ($req->query['q'] ?? ''));
        if (mb_strlen($search) < 2) {
            return ['items' => []];
        }
        $items = Catalog::sort(Catalog::products(Database::connect(), ['q' => mb_substr($search, 0, 80)]), 'relevance');
        return ['items' => array_map([Catalog::class, 'publicView'], array_slice($items, 0, 6))];
    }

    /** GET /api/products/{slug}: product details plus every seller's offer, cheapest first. */
    public function show(Request $req, array $params): array
    {
        $pdo = Database::connect();
        $st = $pdo->prepare('SELECT * FROM products WHERE slug = ?');
        $st->execute([$params['slug']]);
        $p = $st->fetch();
        if (!$p) {
            throw new HttpException(404, 'Product not found');
        }

        $st = $pdo->prepare(
            'SELECT o.id, o.region, o.price_cents, o.original_price_cents,
                    s.id AS seller_id, s.name AS seller_name, s.rating AS seller_rating,
                    s.sales_count AS seller_sales, s.response_mins,
                    (SELECT COUNT(*) FROM game_keys k WHERE k.offer_id = o.id AND k.order_item_id IS NULL) AS stock
             FROM offers o JOIN sellers s ON s.id = o.seller_id
             WHERE o.product_id = ?
             ORDER BY o.price_cents ASC, o.id ASC'
        );
        $st->execute([(int) $p['id']]);
        $offers = [];
        foreach ($st->fetchAll() as $o) {
            if ((int) $o['stock'] < 1) {
                continue;                       // sold out offers are not shown
            }
            $price = (int) $o['price_cents'];
            $orig = (int) $o['original_price_cents'];
            $offers[] = [
                'id' => (int) $o['id'],
                'region' => $o['region'],
                'price_cents' => $price,
                'original_price_cents' => $orig,
                'discount_pct' => $orig > $price ? (int) round(($orig - $price) * 100 / $orig) : 0,
                'stock' => (int) $o['stock'],
                'seller' => [
                    'id' => (int) $o['seller_id'],
                    'name' => $o['seller_name'],
                    'rating' => (float) $o['seller_rating'],
                    'sales_count' => (int) $o['seller_sales'],
                    'response_mins' => (int) $o['response_mins'],
                ],
            ];
        }

        $related = Catalog::sort(
            array_filter(
                Catalog::products($pdo, ['genres' => [$p['genre']]]),
                static fn(array $r) => $r['id'] !== (int) $p['id']
            ),
            'popular'
        );

        return [
            'product' => [
                'id' => (int) $p['id'],
                'slug' => $p['slug'],
                'title' => $p['title'],
                'description' => $p['description'],
                'platform' => $p['platform'],
                'genre' => $p['genre'],
                'publisher' => $p['publisher'],
                'release_year' => (int) $p['release_year'],
                'rating' => (float) $p['rating'],
                'cover_hue' => (int) $p['cover_hue'],
            ],
            'offers' => $offers,
            'related' => array_map([Catalog::class, 'publicView'], array_slice($related, 0, 6)),
        ];
    }
}
