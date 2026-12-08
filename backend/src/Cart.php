<?php
declare(strict_types=1);

namespace App;

use PDO;

/**
 * The cart lives in the browser (localStorage) as [{offer_id, qty}]. The server never trusts it:
 * every price and stock figure is looked up again from the database, here, whenever the cart is shown or paid.
 */
final class Cart
{
    public const MAX_LINES = 20;
    public const MAX_QTY = 5;

    /**
     * @param mixed $raw request body "items"
     * @return array<int,int> offer_id => qty (merged, clamped, validated shape)
     */
    public static function normalize(mixed $raw): array
    {
        if (!is_array($raw)) {
            throw new HttpException(422, 'Cart items must be a list');
        }
        $out = [];
        foreach ($raw as $row) {
            if (!is_array($row) || !isset($row['offer_id'])) {
                throw new HttpException(422, 'Each cart item needs an offer_id and a qty');
            }
            $id = (int) $row['offer_id'];
            $qty = max(1, min(self::MAX_QTY, (int) ($row['qty'] ?? 1)));
            $out[$id] = min(self::MAX_QTY, ($out[$id] ?? 0) + $qty);
        }
        if (count($out) > self::MAX_LINES) {
            throw new HttpException(422, 'Too many different items in the cart');
        }
        // Always process offers in the same order: two simultaneous checkouts then lock keys in the same
        // order and can never deadlock each other.
        ksort($out);
        return $out;
    }

    /**
     * @param array<int,int> $wanted offer_id => qty
     * @return array{lines: array<int,array<string,mixed>>, total_cents:int, ok:bool}
     * A line has available=false when the offer disappeared or has less stock than requested.
     */
    public static function resolve(PDO $pdo, array $wanted): array
    {
        $found = [];
        if ($wanted) {
            $in = implode(',', array_fill(0, count($wanted), '?'));
            $st = $pdo->prepare(
                "SELECT o.id, o.region, o.price_cents, o.original_price_cents,
                        p.id AS product_id, p.slug, p.title, p.platform, p.cover_hue,
                        s.name AS seller_name,
                        (SELECT COUNT(*) FROM game_keys k WHERE k.offer_id = o.id AND k.order_item_id IS NULL) AS stock
                 FROM offers o
                 JOIN products p ON p.id = o.product_id
                 JOIN sellers s ON s.id = o.seller_id
                 WHERE o.id IN ($in)"
            );
            $st->execute(array_keys($wanted));
            foreach ($st->fetchAll() as $r) {
                $found[(int) $r['id']] = $r;
            }
        }

        $lines = [];
        $total = 0;
        $ok = true;
        foreach ($wanted as $offerId => $qty) {
            $r = $found[$offerId] ?? null;
            if ($r === null) {
                $lines[] = ['offer_id' => $offerId, 'qty' => $qty, 'available' => false, 'reason' => 'This offer is no longer available'];
                $ok = false;
                continue;
            }
            $stock = (int) $r['stock'];
            $price = (int) $r['price_cents'];
            $available = $stock >= $qty;
            $ok = $ok && $available;
            if ($available) {
                $total += $price * $qty;
            }
            $lines[] = [
                'offer_id' => $offerId,
                'qty' => $qty,
                'available' => $available,
                'reason' => $available ? null : ($stock === 0 ? 'Sold out' : "Only $stock left"),
                'stock' => $stock,
                'unit_price_cents' => $price,
                'original_price_cents' => (int) $r['original_price_cents'],
                'subtotal_cents' => $price * $qty,
                'region' => $r['region'],
                'seller' => $r['seller_name'],
                'product' => [
                    'id' => (int) $r['product_id'],
                    'slug' => $r['slug'],
                    'title' => $r['title'],
                    'platform' => $r['platform'],
                    'cover_hue' => (int) $r['cover_hue'],
                ],
            ];
        }
        return ['lines' => $lines, 'total_cents' => $total, 'ok' => $ok];
    }
}
