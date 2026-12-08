<?php
declare(strict_types=1);

/**
 * Rebuilds the database from scratch: schema + demo data.
 *   php bin/seed.php
 *
 * Deterministic (fixed random seed) so every run produces identical data.
 * That makes bugs reproducible and demos predictable.
 */

require dirname(__DIR__) . '/src/autoload.php';

use App\Database;
use App\Text;

mt_srand(42);

$cfg = Database::config();
if ($cfg['db_driver'] === 'sqlite') {                       // test stand-in: start from an empty file
    foreach ([$cfg['db_path'], $cfg['db_path'] . '-wal', $cfg['db_path'] . '-shm'] as $f) {
        if (file_exists($f)) {
            unlink($f);
        }
    }
}
$pdo = Database::connect();

// Run the schema statement by statement (statements end with ";" at the end of a line)
$schemaFile = dirname(__DIR__) . '/database/' . ($cfg['db_driver'] === 'sqlite' ? 'schema.sqlite.sql' : 'schema.mysql.sql');
$sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($schemaFile));
foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
    if (trim($stmt) !== '') {
        $pdo->exec($stmt);
    }
}

// ---------------------------------------------------------------- helpers

function normalize(string $s): string
{
    return Text::normalize($s);
}

function slugify(string $s): string
{
    return Text::slugify($s);
}

function pick(array $a): mixed
{
    return $a[mt_rand(0, count($a) - 1)];
}

function keyFor(string $platform): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I: unambiguous like real keys
    $group = fn() => substr(str_shuffle(str_repeat($alphabet, 2)), 0, 5);
    return $group() . '-' . $group() . '-' . $group();
}

// ---------------------------------------------------------------- sellers

$sellerNames = [
    'KeyForge', 'PixelVault', 'GameMarketPro', 'NordicKeys', 'LootLlama', 'DigitalDragon',
    'CheapCartridge', 'ZenGames', 'BlueFoxKeys', 'RedPandaStore', 'QuickActivate', 'TrustyTrader',
];
$insSeller = $pdo->prepare('INSERT INTO sellers (name, rating, sales_count, response_mins) VALUES (?,?,?,?)');
$sellerIds = [];
foreach ($sellerNames as $name) {
    $insSeller->execute([$name, round(mt_rand(380, 500) / 100, 1), mt_rand(800, 90000), mt_rand(1, 15)]);
    $sellerIds[] = (int) $pdo->lastInsertId();
}

// ---------------------------------------------------------------- products
// [title, genre, publisher, year, base price EUR, [platforms], rating, hot (best-seller weight)]

$catalog = [
    ['Cyberpunk 2077', 'RPG', 'CD Projekt', 2020, 29.99, ['Steam', 'Xbox', 'PlayStation'], 4.2, 9],
    ['The Witcher 3: Wild Hunt', 'RPG', 'CD Projekt', 2015, 19.99, ['Steam', 'Xbox', 'Nintendo Switch'], 4.9, 10],
    ['Elden Ring', 'Action RPG', 'FromSoftware', 2022, 49.99, ['Steam', 'Xbox', 'PlayStation'], 4.8, 10],
    ['Red Dead Redemption 2', 'Action', 'Rockstar Games', 2019, 39.99, ['Steam', 'Xbox', 'PlayStation'], 4.8, 9],
    ['Grand Theft Auto V', 'Action', 'Rockstar Games', 2013, 19.99, ['Steam', 'Xbox', 'PlayStation'], 4.7, 10],
    ['Baldur\'s Gate 3', 'RPG', 'Larian Studios', 2023, 59.99, ['Steam', 'PlayStation'], 4.9, 10],
    ['Hades', 'Roguelike', 'Supergiant Games', 2020, 24.99, ['Steam', 'Nintendo Switch', 'Xbox'], 4.8, 7],
    ['Hollow Knight', 'Metroidvania', 'Team Cherry', 2017, 14.99, ['Steam', 'Nintendo Switch'], 4.8, 7],
    ['Stardew Valley', 'Simulation', 'ConcernedApe', 2016, 14.99, ['Steam', 'Nintendo Switch', 'Xbox'], 4.9, 8],
    ['Minecraft', 'Sandbox', 'Mojang', 2011, 26.95, ['Xbox', 'Nintendo Switch', 'PlayStation'], 4.7, 10],
    ['Terraria', 'Sandbox', 'Re-Logic', 2011, 9.99, ['Steam', 'Nintendo Switch'], 4.8, 7],
    ['Portal 2', 'Puzzle', 'Valve', 2011, 9.99, ['Steam'], 4.9, 5],
    ['Half-Life: Alyx', 'VR Shooter', 'Valve', 2020, 49.99, ['Steam'], 4.8, 3],
    ['Counter-Strike 2 Prime Status', 'Shooter', 'Valve', 2023, 14.99, ['Steam'], 4.0, 8],
    ['Dota 2 Battle Pass', 'MOBA', 'Valve', 2023, 9.99, ['Steam'], 4.0, 3],
    ['EA Sports FC 25', 'Sports', 'Electronic Arts', 2024, 59.99, ['EA App', 'PlayStation', 'Xbox'], 3.6, 9],
    ['Battlefield 2042', 'Shooter', 'Electronic Arts', 2021, 19.99, ['EA App', 'Steam'], 3.4, 4],
    ['It Takes Two', 'Co-op Adventure', 'Hazelight', 2021, 29.99, ['EA App', 'Steam', 'PlayStation'], 4.8, 6],
    ['Mass Effect Legendary Edition', 'RPG', 'BioWare', 2021, 39.99, ['EA App', 'Steam'], 4.7, 5],
    ['The Sims 4', 'Simulation', 'Electronic Arts', 2014, 19.99, ['EA App', 'Steam'], 3.9, 7],
    ['Fortnite 2800 V-Bucks', 'Currency', 'Epic Games', 2024, 19.99, ['Epic Games', 'Xbox', 'PlayStation'], 4.3, 9],
    ['Alan Wake 2', 'Horror', 'Remedy', 2023, 49.99, ['Epic Games', 'PlayStation'], 4.6, 4],
    ['Control Ultimate Edition', 'Action', 'Remedy', 2019, 24.99, ['Epic Games', 'Steam'], 4.4, 3],
    ['Rocket League', 'Sports', 'Psyonix', 2015, 9.99, ['Epic Games', 'Nintendo Switch'], 4.5, 6],
    ['The Legend of Zelda: Tears of the Kingdom', 'Adventure', 'Nintendo', 2023, 59.99, ['Nintendo Switch'], 4.9, 10],
    ['Super Mario Odyssey', 'Platformer', 'Nintendo', 2017, 49.99, ['Nintendo Switch'], 4.8, 8],
    ['Animal Crossing: New Horizons', 'Simulation', 'Nintendo', 2020, 49.99, ['Nintendo Switch'], 4.6, 8],
    ['Mario Kart 8 Deluxe', 'Racing', 'Nintendo', 2017, 49.99, ['Nintendo Switch'], 4.8, 9],
    ['Pokémon Scarlet', 'RPG', 'Nintendo', 2022, 54.99, ['Nintendo Switch'], 3.9, 7],
    ['Metroid Dread', 'Metroidvania', 'Nintendo', 2021, 49.99, ['Nintendo Switch'], 4.7, 4],
    ['God of War Ragnarök', 'Action', 'Sony', 2022, 59.99, ['PlayStation', 'Steam'], 4.8, 8],
    ['Spider-Man 2', 'Action', 'Insomniac Games', 2023, 59.99, ['PlayStation', 'Steam'], 4.6, 7],
    ['The Last of Us Part I', 'Action Adventure', 'Naughty Dog', 2022, 49.99, ['PlayStation', 'Steam'], 4.6, 6],
    ['Horizon Forbidden West', 'Action RPG', 'Guerrilla Games', 2022, 49.99, ['PlayStation', 'Steam'], 4.5, 5],
    ['Gran Turismo 7', 'Racing', 'Polyphony Digital', 2022, 49.99, ['PlayStation'], 4.3, 4],
    ['Ghost of Tsushima Director\'s Cut', 'Action', 'Sucker Punch', 2021, 49.99, ['PlayStation', 'Steam'], 4.8, 7],
    ['Halo Infinite', 'Shooter', 'Xbox Game Studios', 2021, 39.99, ['Xbox', 'Steam'], 4.0, 5],
    ['Forza Horizon 5', 'Racing', 'Xbox Game Studios', 2021, 49.99, ['Xbox', 'Steam'], 4.7, 8],
    ['Starfield', 'RPG', 'Bethesda', 2023, 69.99, ['Xbox', 'Steam'], 3.9, 6],
    ['Microsoft Flight Simulator', 'Simulation', 'Xbox Game Studios', 2020, 59.99, ['Xbox', 'Steam'], 4.4, 3],
    ['Xbox Game Pass Ultimate 3 Months', 'Subscription', 'Microsoft', 2024, 44.99, ['Xbox'], 4.6, 10],
    ['PlayStation Plus Essential 12 Months', 'Subscription', 'Sony', 2024, 71.99, ['PlayStation'], 4.6, 9],
    ['Nintendo eShop Gift Card 50 EUR', 'Gift Card', 'Nintendo', 2024, 50.00, ['Nintendo Switch'], 4.9, 8],
    ['Steam Wallet Gift Card 50 EUR', 'Gift Card', 'Valve', 2024, 50.00, ['Steam'], 4.9, 10],
    ['Resident Evil 4', 'Horror', 'Capcom', 2023, 39.99, ['Steam', 'PlayStation', 'Xbox'], 4.8, 7],
    ['Monster Hunter: World', 'Action RPG', 'Capcom', 2018, 14.99, ['Steam', 'PlayStation'], 4.5, 5],
    ['Street Fighter 6', 'Fighting', 'Capcom', 2023, 44.99, ['Steam', 'PlayStation', 'Xbox'], 4.5, 5],
    ['Devil May Cry 5', 'Action', 'Capcom', 2019, 14.99, ['Steam', 'Xbox'], 4.7, 4],
    ['Dark Souls III', 'Action RPG', 'FromSoftware', 2016, 29.99, ['Steam', 'PlayStation', 'Xbox'], 4.7, 6],
    ['Sekiro: Shadows Die Twice', 'Action', 'FromSoftware', 2019, 39.99, ['Steam', 'PlayStation'], 4.7, 5],
    ['Persona 5 Royal', 'JRPG', 'Atlus', 2022, 39.99, ['Steam', 'PlayStation', 'Nintendo Switch'], 4.9, 6],
    ['Final Fantasy VII Remake', 'JRPG', 'Square Enix', 2021, 39.99, ['Steam', 'PlayStation', 'Epic Games'], 4.5, 5],
    ['Civilization VI', 'Strategy', '2K', 2016, 14.99, ['Steam', 'Epic Games', 'Nintendo Switch'], 4.4, 5],
    ['XCOM 2', 'Strategy', '2K', 2016, 9.99, ['Steam', 'Epic Games'], 4.4, 3],
    ['Borderlands 3', 'Looter Shooter', '2K', 2019, 19.99, ['Steam', 'Epic Games', 'Xbox'], 4.0, 4],
    ['Assassin\'s Creed Valhalla', 'Action RPG', 'Ubisoft', 2020, 24.99, ['Steam', 'PlayStation', 'Xbox'], 4.2, 6],
    ['Far Cry 6', 'Shooter', 'Ubisoft', 2021, 19.99, ['Steam', 'PlayStation', 'Xbox'], 3.9, 4],
    ['Rainbow Six Siege', 'Shooter', 'Ubisoft', 2015, 9.99, ['Steam', 'PlayStation', 'Xbox'], 4.2, 6],
    ['Cities: Skylines', 'Simulation', 'Paradox', 2015, 9.99, ['Steam', 'Xbox', 'Nintendo Switch'], 4.6, 4],
    ['Hogwarts Legacy', 'Action RPG', 'Warner Bros.', 2023, 49.99, ['Steam', 'PlayStation', 'Xbox'], 4.4, 8],
    ['Lies of P', 'Action RPG', 'Neowiz', 2023, 44.99, ['Steam', 'PlayStation', 'Xbox'], 4.6, 5],
];

// Regions: key activation is geo-locked. Most sellers offer GLOBAL; some are regional (and cheaper).
$regions = ['GLOBAL', 'EUROPE', 'NORTH AMERICA', 'UNITED KINGDOM'];

$insProduct = $pdo->prepare(
    'INSERT INTO products (slug, title, title_norm, description, platform, genre, publisher, release_year, rating, cover_hue, sales_count)
     VALUES (?,?,?,?,?,?,?,?,?,?,?)'
);
$insOffer = $pdo->prepare(
    'INSERT INTO offers (product_id, seller_id, region, price_cents, original_price_cents) VALUES (?,?,?,?,?)'
);
$insKey = $pdo->prepare('INSERT INTO game_keys (offer_id, key_code) VALUES (?,?)');

$pdo->beginTransaction(); // one transaction = seeding takes milliseconds instead of seconds

$productCount = $offerCount = $keyCount = 0;
foreach ($catalog as [$title, $genre, $publisher, $year, $base, $platforms, $rating, $hot]) {
    foreach ($platforms as $platform) {
        // Same game costs a bit different per platform
        $platformFactor = match ($platform) {
            'PlayStation', 'Xbox' => 1.05,
            'Nintendo Switch' => 1.10,
            default => 1.00,
        };
        $slug = slugify($title . ' ' . $platform);
        $description = sprintf(
            '%s is a %s title by %s, released in %d. Instantly receive your digital %s key by email and in your order history, '
            . 'then redeem it on %s. Compare offers from verified sellers and pick the best price for your region.',
            $title,
            strtolower($genre),
            $publisher,
            $year,
            $platform,
            $platform
        );
        $insProduct->execute([
            $slug, $title, normalize($title), $description, $platform, $genre, $publisher, $year,
            $rating, mt_rand(0, 359), $hot * mt_rand(900, 4000),
        ]);
        $productId = (int) $pdo->lastInsertId();
        $productCount++;

        // 3..6 sellers, each in 1 region, so the comparison table on the product page has real content
        $sellers = $sellerIds;
        shuffle($sellers);
        foreach (array_slice($sellers, 0, mt_rand(3, 6)) as $sellerId) {
            $region = mt_rand(1, 10) <= 6 ? 'GLOBAL' : pick(array_slice($regions, 1));
            // Seller price: base * platform * (0.60 .. 1.05), cheaper in non-global regions
            $discount = mt_rand(60, 105) / 100 * ($region === 'GLOBAL' ? 1.0 : 0.93);
            $price = (int) round($base * $platformFactor * $discount * 100);
            $price = max(99, intdiv($price, 5) * 5 - 1);         // psychological pricing: ...x.x4 / x.x9
            $original = (int) round($base * $platformFactor * 100 * (mt_rand(0, 100) < 85 ? 1.0 : 1.15));
            $original = max($original, $price);                  // CHECK: never "discount" a negative amount

            try {
                $insOffer->execute([$productId, $sellerId, $region, $price, $original]);
            } catch (PDOException $e) {
                continue; // UNIQUE(product, seller, region) collision: skip, harmless
            }
            $offerId = (int) $pdo->lastInsertId();
            $offerCount++;

            for ($k = mt_rand(2, 8); $k > 0; $k--) {
                $insKey->execute([$offerId, keyFor($platform)]);
                $keyCount++;
            }
        }
    }
}

// ---------------------------------------------------------------- banners (homepage block #1)

$banners = [
    ['Black Friday is here', 'Up to 70% off thousands of keys from verified sellers.', 'Shop deals', '/store?sort=discount', 280, 330],
    ['Elden Ring, from a trusted seller', 'Compare prices across sellers and save on your next adventure.', 'View offers', '/store?q=elden', 20, 50],
    ['Gift cards, instantly', 'Steam, Nintendo and more. Delivered in seconds.', 'Browse gift cards', '/store?q=gift+card', 195, 240],
];
$insBanner = $pdo->prepare(
    'INSERT INTO banners (title, subtitle, cta_label, cta_link, hue_from, hue_to, position) VALUES (?,?,?,?,?,?,?)'
);
foreach ($banners as $i => $b) {
    $insBanner->execute([...$b, $i]);
}

$pdo->commit();

printf("Seeded: %d products, %d sellers, %d offers, %d keys, %d banners\n",
    $productCount, count($sellerIds), $offerCount, $keyCount, count($banners));
