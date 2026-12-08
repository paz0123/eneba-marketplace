<?php
declare(strict_types=1);

/**
 * All settings in one place. Order of precedence:
 *   1. config.local.php (gitignored, for shared hosts without env vars)
 *   2. environment variables (Render, Docker, Apache SetEnv)
 *   3. XAMPP defaults below
 */
$config = [
    'db_driver'   => getenv('DB_DRIVER') ?: 'mysql',          // 'sqlite' is only used by our local tests
    'db_host'     => getenv('DB_HOST') ?: '127.0.0.1',
    'db_port'     => getenv('DB_PORT') ?: '3306',
    'db_name'     => getenv('DB_NAME') ?: 'eneba',
    'db_user'     => getenv('DB_USER') ?: 'root',              // XAMPP default
    'db_pass'     => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '', // XAMPP default: empty
    'db_path'     => getenv('DB_PATH') ?: __DIR__ . '/database/test.sqlite',
    'jwt_secret'  => getenv('JWT_SECRET') ?: 'dev-secret-change-me-in-production',
    'jwt_ttl'     => 60 * 60 * 24 * 7,                         // tokens live 7 days
    'cors_origin' => getenv('CORS_ORIGIN') ?: '*',            // set to your Vercel URL in production
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace($config, require $local);
}

return $config;
