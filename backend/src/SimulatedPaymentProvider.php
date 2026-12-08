<?php
declare(strict_types=1);

namespace App;

/**
 * Simulated provider. No money, no real card data is stored: we validate and forget.
 *   4242 4242 4242 4242  -> approved        4000 0000 0000 0002 -> declined
 *   4000 0000 0000 9995  -> insufficient funds
 * Any other Luhn-valid number is approved.
 */
final class SimulatedPaymentProvider implements PaymentProvider
{
    public function charge(int $amountCents, array $card): PaymentResult
    {
        $number = preg_replace('/\D/', '', (string) ($card['number'] ?? ''));
        $exp = trim((string) ($card['exp'] ?? ''));
        $cvc = trim((string) ($card['cvc'] ?? ''));

        $errors = [];
        if (strlen($number) < 13 || strlen($number) > 19 || !self::luhn($number)) {
            $errors['number'] = 'Enter a valid card number (try 4242 4242 4242 4242)';
        }
        if (!preg_match('#^(0[1-9]|1[0-2])\s*/\s*(\d{2})$#', $exp, $m) || ((int) $m[2] + 2000) * 100 + (int) $m[1] < (int) date('Ym')) {
            $errors['exp'] = 'Enter a valid, future expiry date (MM/YY)';
        }
        if (!preg_match('/^\d{3,4}$/', $cvc)) {
            $errors['cvc'] = 'Enter the 3 or 4 digit security code';
        }
        if ($errors) {
            throw new HttpException(422, 'Please check your card details', $errors);
        }

        return match ($number) {
            '4000000000000002' => new PaymentResult(false, '', 'Your card was declined.'),
            '4000000000009995' => new PaymentResult(false, '', 'Insufficient funds.'),
            default => new PaymentResult(true, 'sim_' . bin2hex(random_bytes(8))),
        };
    }

    /** Luhn checksum: the check-digit algorithm every real card number satisfies. */
    public static function luhn(string $digits): bool
    {
        $sum = 0;
        $alt = false;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $n = (int) $digits[$i];
            if ($alt) {
                $n *= 2;
                if ($n > 9) {
                    $n -= 9;
                }
            }
            $sum += $n;
            $alt = !$alt;
        }
        return $sum % 10 === 0;
    }
}
