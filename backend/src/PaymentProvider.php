<?php
declare(strict_types=1);

namespace App;

/**
 * Checkout depends on THIS interface, not on a concrete provider. To use Stripe test mode you would
 * write StripeProvider implements PaymentProvider and change one line in the OrderController.
 */
interface PaymentProvider
{
    /** @param array{number?:string,exp?:string,cvc?:string,name?:string} $card */
    public function charge(int $amountCents, array $card): PaymentResult;
}
