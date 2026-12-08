<?php
declare(strict_types=1);

/**
 * Writes database/eneba.sql: MySQL schema + all demo data in ONE file you can import in phpMyAdmin
 * (handy on hosts without a command line). Run after seeding:  php bin/export-sql.php
 */
require dirname(__DIR__) . '/src/autoload.php';

use App\Database;

$pdo = Database::connect();
$out = "-- Eneba marketplace: schema + demo data. Import in phpMyAdmin (database: eneba).\n";
$out .= "SET NAMES utf8mb4;\n\n";
$out .= file_get_contents(dirname(__DIR__) . '/database/schema.mysql.sql') . "\n";

// order matters: parents before children (foreign keys)
foreach (['sellers', 'products', 'offers', 'banners', 'game_keys'] as $table) {
    $rows = $pdo->query("SELECT * FROM $table ORDER BY id")->fetchAll();
    if (!$rows) {
        continue;
    }
    $cols = array_keys($rows[0]);
    $out .= "\n-- $table (" . count($rows) . " rows)\n";
    foreach (array_chunk($rows, 200) as $chunk) {
        $values = array_map(static function (array $r) use ($pdo): string {
            return '(' . implode(',', array_map(
                static fn($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string) $v : $pdo->quote((string) $v)),
                $r
            )) . ')';
        }, $chunk);
        $out .= "INSERT INTO $table (" . implode(',', $cols) . ") VALUES\n" . implode(",\n", $values) . ";\n";
    }
}
file_put_contents(dirname(__DIR__) . '/database/eneba.sql', $out);
printf("Wrote database/eneba.sql (%d KB)\n", strlen($out) / 1024);
