<?php
declare(strict_types=1);

namespace App;

use PDO;

/**
 * One place that knows how to open the database.
 * Everything else asks Database::connect() and never builds its own connection.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function path(): string
    {
        return getenv('DB_PATH') ?: dirname(__DIR__) . '/database/marketplace.sqlite';
    }

    public static function connect(): PDO
    {
        if (self::$pdo === null) {
            $pdo = new PDO('sqlite:' . self::path());
            // Throw exceptions instead of silently returning false: bugs should be loud.
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            // SQLite does NOT enforce foreign keys unless asked, per connection.
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA journal_mode = WAL');
            self::$pdo = $pdo;
        }
        return self::$pdo;
    }
}
