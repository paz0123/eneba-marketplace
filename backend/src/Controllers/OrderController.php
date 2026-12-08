<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Cart;
use App\Database;
use App\HttpException;
use App\PaymentProvider;
use App\Request;
use App\SimulatedPaymentProvider;
use PDO;

final class OrderController
{
    public function __construct(private ?PaymentProvider $payments = null)
    {
        // The one line to change to switch to a real provider's test mode.
        $this->payments ??= new SimulatedPaymentProvider();
    }

    /**
     * POST /api/checkout {items:[{offer_id, qty}], payment:{number, exp, cvc, name}}   (sign-in required)
     *
     * Everything happens in ONE database transaction, so it is all-or-nothing:
     *   create order -> reserve one unsold key per unit -> charge the card -> commit
     * If the card is declined (or anything throws), rollback releases every reserved key.
     */
    public function checkout(Request $req): array
    {
        $pdo = Database::connect();
        $user = Auth::require($req, $pdo);

        $wanted = Cart::normalize($req->body['items'] ?? []);
        if (!$wanted) {
            throw new HttpException(422, 'Your cart is empty');
        }
        // Prices and stock are re-read from the database. Whatever the browser claims is ignored.
        $cart = Cart::resolve($pdo, $wanted);
        if (!$cart['ok']) {
            throw new HttpException(409, 'Some items in your cart changed. Please review your cart.', ['cart' => $cart]);
        }
        $card = is_array($req->body['payment'] ?? null) ? $req->body['payment'] : [];

        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO orders (user_id, total_cents, status) VALUES (?,?,?)')
                ->execute([$user['id'], $cart['total_cents'], 'paid']);
            $orderId = (int) $pdo->lastInsertId();

            $insItem = $pdo->prepare('INSERT INTO order_items (order_id, offer_id, price_cents) VALUES (?,?,?)');
            foreach ($cart['lines'] as $line) {
                for ($i = 0; $i < $line['qty']; $i++) {
                    $insItem->execute([$orderId, $line['offer_id'], $line['unit_price_cents']]);
                    $this->claimKey($pdo, $line['offer_id'], (int) $pdo->lastInsertId());
                }
            }

            $result = $this->payments->charge($cart['total_cents'], $card);   // may throw 422 on bad card data
            if (!$result->ok) {
                throw new HttpException(402, $result->message ?: 'Payment failed');
            }
            $pdo->prepare('UPDATE orders SET payment_ref = ? WHERE id = ?')->execute([$result->reference, $orderId]);

            // "Best sellers" is live: every purchase moves the ranking
            $bump = $pdo->prepare('UPDATE products SET sales_count = sales_count + ? WHERE id = ?');
            foreach ($cart['lines'] as $line) {
                $bump->execute([$line['qty'], $line['product']['id']]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return ['order' => $this->load($pdo, $user['id'], $orderId)[0]];
    }

    /** GET /api/orders (sign-in required): the user's order history, keys included. */
    public function index(Request $req): array
    {
        $pdo = Database::connect();
        $user = Auth::require($req, $pdo);
        return ['items' => $this->load($pdo, $user['id'])];
    }

    /** GET /api/orders/{id} */
    public function show(Request $req, array $params): array
    {
        $pdo = Database::connect();
        $user = Auth::require($req, $pdo);
        $orders = $this->load($pdo, $user['id'], (int) $params['id']);
        // Same 404 whether the order does not exist or belongs to someone else: no information leak.
        return ['order' => $orders[0] ?? throw new HttpException(404, 'Order not found')];
    }

    /**
     * Attach one unsold key of the offer to the order item. Safe under concurrency:
     * the UPDATE only succeeds if the key is STILL unsold at that instant (rowCount 1).
     * If another buyer grabbed it first, rowCount is 0 and we pick another key.
     */
    private function claimKey(PDO $pdo, int $offerId, int $orderItemId): void
    {
        // MySQL: FOR UPDATE = "read the LATEST committed data and lock this row". Without it, REPEATABLE READ
        // would keep showing us our own stale snapshot, and a retry after losing a race could never succeed.
        $lock = Database::config()['db_driver'] === 'mysql' ? ' FOR UPDATE' : '';
        $find = $pdo->prepare('SELECT id FROM game_keys WHERE offer_id = ? AND order_item_id IS NULL ORDER BY id LIMIT 1' . $lock);
        $take = $pdo->prepare('UPDATE game_keys SET order_item_id = ? WHERE id = ? AND order_item_id IS NULL');
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $find->execute([$offerId]);
            $keyId = $find->fetchColumn();
            if ($keyId === false) {
                break;
            }
            $take->execute([$orderItemId, (int) $keyId]);
            if ($take->rowCount() === 1) {
                return;
            }
        }
        throw new HttpException(409, 'An item just sold out. Please review your cart.');
    }

    /** @return array<int,array<string,mixed>> orders of this user (optionally one), newest first */
    private function load(PDO $pdo, int $userId, ?int $orderId = null): array
    {
        $sql = 'SELECT id, total_cents, status, created_at FROM orders WHERE user_id = ?' . ($orderId ? ' AND id = ?' : '') . ' ORDER BY id DESC';
        $st = $pdo->prepare($sql);
        $st->execute($orderId ? [$userId, $orderId] : [$userId]);
        $orders = [];
        foreach ($st->fetchAll() as $o) {
            $orders[(int) $o['id']] = [
                'id' => (int) $o['id'],
                'total_cents' => (int) $o['total_cents'],
                'status' => $o['status'],
                'created_at' => $o['created_at'],
                'items' => [],
            ];
        }
        if (!$orders) {
            return [];
        }
        $in = implode(',', array_fill(0, count($orders), '?'));
        $st = $pdo->prepare(
            "SELECT i.order_id, i.id AS item_id, i.price_cents, k.key_code,
                    p.slug, p.title, p.platform, p.cover_hue, o.region, s.name AS seller_name
             FROM order_items i
             JOIN offers o ON o.id = i.offer_id
             JOIN products p ON p.id = o.product_id
             JOIN sellers s ON s.id = o.seller_id
             LEFT JOIN game_keys k ON k.order_item_id = i.id
             WHERE i.order_id IN ($in)
             ORDER BY i.id"
        );
        $st->execute(array_keys($orders));
        foreach ($st->fetchAll() as $r) {
            $orders[(int) $r['order_id']]['items'][] = [
                'title' => $r['title'],
                'slug' => $r['slug'],
                'platform' => $r['platform'],
                'cover_hue' => (int) $r['cover_hue'],
                'region' => $r['region'],
                'seller' => $r['seller_name'],
                'price_cents' => (int) $r['price_cents'],
                'key' => $r['key_code'],
            ];
        }
        return array_values($orders);
    }
}
