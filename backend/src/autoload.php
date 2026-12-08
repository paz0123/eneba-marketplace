<?php
declare(strict_types=1);

// Tiny PSR-4 style autoloader, so we need no Composer. "App\Foo" -> src/Foo.php, "App\Controllers\X" -> src/Controllers/X.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// Http.php holds two small classes (Request, HttpException); load it up front.
require_once __DIR__ . '/Http.php';
