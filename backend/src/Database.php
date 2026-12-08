<?php
declare(strict_types=1);

namespace App;

use PDO;

/**
 * The only place that knows how to open the database.
 * Everything else calls Database::connect(), nobody builds their own connection.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function config(): array
    {
        static $config = null;
        return $config ??= require dirname(__DIR__) . '/config.php';
    }

    public static function connect(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        $c = self::config();

        if ($c['db_driver'] === 'sqlite') {          // test-only stand-in, see tests/
            $pdo = new PDO('sqlite:' . $c['db_path']);
            $pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $c['db_host'], $c['db_port'], $c['db_name']);
            $pdo = new PDO($dsn, $c['db_user'], $c['db_pass']);
            // Real prepared statements: values are never glued into SQL text -> no SQL injection.
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        }
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);   // bugs should be loud
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return self::$pdo = $pdo;
    }

    public static function reset(): void
    {
        self::$pdo = null;
    }
}
