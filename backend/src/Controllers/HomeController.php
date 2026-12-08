<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Catalog;
use App\Database;
use App\Request;

/**
 * One method = one homepage block = one endpoint = one query. The React homepage calls each of
 * them independently, so a block can fail, load, or be changed without touching the others.
 * (In a bigger system each could be its own microservice; the contract with the frontend is the same.)
 */
final class HomeController
{
    private const LIMIT = 10;

    /** GET /api/home/banners: from the `banners` table */
    public function banners(Request $req): array
    {
        $rows = Database::connect()->query('SELECT * FROM banners WHERE active = 1 ORDER BY position ASC')->fetchAll();
        return ['items' => array_map(static fn(array $b) => [
            'id' => (int) $b['id'],
            'title' => $b['title'],
            'subtitle' => $b['subtitle'],
            'cta_label' => $b['cta_label'],
            'cta_link' => $b['cta_link'],
            'hue_from' => (int) $b['hue_from'],
            'hue_to' => (int) $b['hue_to'],
        ], $rows)];
    }

    /** GET /api/home/best-sellers: ranked by products.sales_count (checkout increments it) */
    public function bestSellers(Request $req): array
    {
        $items = Catalog::sort(Catalog::products(Database::connect()), 'popular');
        return ['items' => array_map([Catalog::class, 'publicView'], array_slice($items, 0, self::LIMIT))];
    }

    /** GET /api/home/deals: biggest discount on the cheapest offer */
    public function deals(Request $req): array
    {
        $items = array_filter(Catalog::products(Database::connect()), static fn(array $p) => $p['discount_pct'] > 0);
        $items = Catalog::sort($items, 'discount');
        return ['items' => array_map([Catalog::class, 'publicView'], array_slice($items, 0, self::LIMIT))];
    }

    /** GET /api/home/new-releases */
    public function newReleases(Request $req): array
    {
        $items = Catalog::sort(Catalog::products(Database::connect()), 'newest');
        return ['items' => array_map([Catalog::class, 'publicView'], array_slice($items, 0, self::LIMIT))];
    }

    /** GET /api/home/gift-cards: gift cards, subscriptions and in-game currency */
    public function giftCards(Request $req): array
    {
        $items = Catalog::products(Database::connect(), ['genres' => ['Gift Card', 'Subscription', 'Currency']]);
        $items = Catalog::sort($items, 'popular');
        return ['items' => array_map([Catalog::class, 'publicView'], array_slice($items, 0, self::LIMIT))];
    }
}
