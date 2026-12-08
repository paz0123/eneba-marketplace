<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Cart;
use App\Database;
use App\Request;

final class CartController
{
    /** POST /api/cart/validate {items:[{offer_id, qty}]}: public. Returns real prices and stock for the cart page. */
    public function validate(Request $req): array
    {
        return Cart::resolve(Database::connect(), Cart::normalize($req->body['items'] ?? []));
    }
}
