<?php
declare(strict_types=1);

namespace App;

use PDO;

/**
 * Read-side logic shared by the store, search, product page and every homepage block.
 *
 * One idea: a catalog row is a PRODUCT shown with its CHEAPEST matching offer ("from 14,99 EUR").
 * We fetch the matching offers with SQL, then group them per product in PHP. It keeps the SQL
 * simple and identical on MySQL/MariaDB/SQLite, and a few thousand rows is nothing for PHP.
 */
final class Catalog
{
    /** SQL fragment: an offer is only sellable while it still has an unsold key. */
    private const IN_STOCK = 'EXISTS (SELECT 1 FROM game_keys k WHERE k.offer_id = o.id AND k.order_item_id IS NULL)';

    /**
     * @param array{platforms?:string[],regions?:string[],genres?:string[],min_cents?:?int,max_cents?:?int,q?:string} $f
     * @return array<int, array<string,mixed>>  product summaries (unsorted unless q is given)
     */
    public static function products(PDO $pdo, array $f = []): array
    {
        $where = [self::IN_STOCK];
        $args = [];
        foreach (['platforms' => 'p.platform', 'regions' => 'o.region', 'genres' => 'p.genre'] as $key => $column) {
            if (!empty($f[$key])) {
                $where[] = $column . ' IN (' . implode(',', array_fill(0, count($f[$key]), '?')) . ')';
                array_push($args, ...array_values($f[$key]));
            }
        }
        if (isset($f['min_cents'])) {
            $where[] = 'o.price_cents >= ?';
            $args[] = $f['min_cents'];
        }
        if (isset($f['max_cents'])) {
            $where[] = 'o.price_cents <= ?';
            $args[] = $f['max_cents'];
        }

        $sql = 'SELECT p.id, p.slug, p.title, p.title_norm, p.platform, p.genre, p.publisher, p.release_year,
                       p.rating, p.cover_hue, p.sales_count,
                       o.id AS offer_id, o.region, o.price_cents, o.original_price_cents
                FROM products p JOIN offers o ON o.product_id = p.id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY o.price_cents ASC, o.id ASC';
        $st = $pdo->prepare($sql);
        $st->execute($args);

        $q = trim((string) ($f['q'] ?? ''));
        $byProduct = [];
        $rejected = [];     // product ids that do not match the search query
        foreach ($st->fetchAll() as $r) {
            $id = (int) $r['id'];
            if (isset($rejected[$id])) {
                continue;
            }
            if (!isset($byProduct[$id])) {
                // Search relevance is per product, so compute it once, on the first row we see
                $score = 1.0;
                if ($q !== '') {
                    $score = Search::score($q, $r['title_norm'], Text::normalize($r['platform'] . ' ' . $r['publisher']));
                    if ($score <= 0) {
                        $rejected[$id] = true;
                        continue;
                    }
                }
                $price = (int) $r['price_cents'];
                $orig = (int) $r['original_price_cents'];
                // Rows arrive cheapest-first, so the first row of a product IS its cheapest offer
                $byProduct[$id] = [
                    'id' => $id,
                    'slug' => $r['slug'],
                    'title' => $r['title'],
                    'platform' => $r['platform'],
                    'genre' => $r['genre'],
                    'publisher' => $r['publisher'],
                    'release_year' => (int) $r['release_year'],
                    'rating' => (float) $r['rating'],
                    'cover_hue' => (int) $r['cover_hue'],
                    'sales_count' => (int) $r['sales_count'],
                    'price_cents' => $price,
                    'original_price_cents' => $orig,
                    'discount_pct' => $orig > $price ? (int) round(($orig - $price) * 100 / $orig) : 0,
                    'offer_count' => 0,
                    'regions' => [],
                    'score' => $score,
                ];
            }
            $byProduct[$id]['offer_count']++;
            $byProduct[$id]['regions'][$r['region']] = true;
        }
        return array_map(
            static fn(array $p) => ['regions' => array_keys($p['regions'])] + $p,
            array_values($byProduct)
        );
    }

    /** Sort in place. Unknown sort keys fall back to popularity. */
    public static function sort(array $items, string $sort): array
    {
        $cmp = match ($sort) {
            'relevance' => fn($a, $b) => [$b['score'], $b['sales_count']] <=> [$a['score'], $a['sales_count']],
            'price_asc' => fn($a, $b) => [$a['price_cents'], $a['id']] <=> [$b['price_cents'], $b['id']],
            'price_desc' => fn($a, $b) => [$b['price_cents'], $a['id']] <=> [$a['price_cents'], $b['id']],
            'discount' => fn($a, $b) => [$b['discount_pct'], $b['sales_count']] <=> [$a['discount_pct'], $a['sales_count']],
            'rating' => fn($a, $b) => [$b['rating'], $b['sales_count']] <=> [$a['rating'], $a['sales_count']],
            'newest' => fn($a, $b) => [$b['release_year'], $b['sales_count']] <=> [$a['release_year'], $a['sales_count']],
            default => fn($a, $b) => [$b['sales_count'], $a['id']] <=> [$a['sales_count'], $b['id']],
        };
        usort($items, $cmp);
        return $items;
    }

    /** Public shape: drop internal fields. */
    public static function publicView(array $p): array
    {
        unset($p['score']);
        return $p;
    }
}
