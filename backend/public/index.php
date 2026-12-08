<?php
declare(strict_types=1);

/**
 * Front controller: EVERY request ends up here (see .htaccess), we pick a handler and answer in JSON.
 */

require dirname(__DIR__) . '/src/autoload.php';

use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\CatalogController;
use App\Controllers\HomeController;
use App\Controllers\OrderController;
use App\Database;
use App\HttpException;
use App\Request;
use App\Router;

// ---- CORS: the React app (another origin) is allowed to call us -----------------------------------
$origin = Database::config()['cors_origin'];
header('Access-Control-Allow-Origin: ' . $origin);
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Max-Age: 86400');
if ($origin !== '*') {
    header('Vary: Origin');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {      // browser "preflight": answer yes, send nothing
    http_response_code(204);
    exit;
}

// ---- routes: the whole API at a glance --------------------------------------------------------------
$catalog = new CatalogController();
$home = new HomeController();
$auth = new AuthController();
$cart = new CartController();
$orders = new OrderController();

$router = new Router();
$router->add('GET', '/api/health', fn() => ['status' => 'ok']);

// Store + search + product page
$router->add('GET', '/api/filters', [$catalog, 'filters']);
$router->add('GET', '/api/products', [$catalog, 'list']);
$router->add('GET', '/api/products/{slug}', [$catalog, 'show']);
$router->add('GET', '/api/search/suggest', [$catalog, 'suggest']);

// Homepage blocks: one endpoint each
$router->add('GET', '/api/home/banners', [$home, 'banners']);
$router->add('GET', '/api/home/best-sellers', [$home, 'bestSellers']);
$router->add('GET', '/api/home/deals', [$home, 'deals']);
$router->add('GET', '/api/home/new-releases', [$home, 'newReleases']);
$router->add('GET', '/api/home/gift-cards', [$home, 'giftCards']);

// Auth
$router->add('POST', '/api/auth/register', [$auth, 'register']);
$router->add('POST', '/api/auth/login', [$auth, 'login']);
$router->add('GET', '/api/auth/me', [$auth, 'me']);

// Cart, checkout, orders
$router->add('POST', '/api/cart/validate', [$cart, 'validate']);
$router->add('POST', '/api/checkout', [$orders, 'checkout']);
$router->add('GET', '/api/orders', [$orders, 'index']);
$router->add('GET', '/api/orders/{id}', [$orders, 'show']);

// ---- run ---------------------------------------------------------------------------------------------
header('Content-Type: application/json; charset=utf-8');
try {
    $data = $router->dispatch(Request::fromGlobals());
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (HttpException $e) {
    http_response_code($e->status);
    echo json_encode(['error' => $e->getMessage(), 'details' => $e->details], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log((string) $e);                              // full detail goes to the server log only
    http_response_code(500);
    echo json_encode(['error' => 'Something went wrong on our side']);
}
