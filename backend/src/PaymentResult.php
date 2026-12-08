<?php
declare(strict_types=1);

namespace App;

/** What a payment provider returns. */
final class PaymentResult
{
    public function __construct(public readonly bool $ok, public readonly string $reference, public readonly string $message = '')
    {
    }
}
