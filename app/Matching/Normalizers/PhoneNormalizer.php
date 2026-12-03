<?php

namespace App\Matching\Normalizers;

/**
 * Reduces a phone number to its national significant part so that
 * "+20 100 123 4567", "01001234567" and "00201001234567" compare equal.
 *
 * Numbers from the home country come back without trunk prefix or country
 * code. Numbers from another country keep their calling code and a leading
 * "+", so they can never collide with a home-market number.
 */
final class PhoneNormalizer
{
    public function __construct(
        private readonly string $homeCountryCode = '20',
        private readonly int $minDigits = 8,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            (string) config('duplicates.home_country_code', '20'),
            (int) config('duplicates.min_phone_digits', 8),
        );
    }

    public function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $raw = ArabicText::digitsToAscii(trim($raw));
        // Drop an extension ("ext 12", "x12", "#12") before reading digits.
        $raw = preg_replace('/\s*(?:ext\.?|extension|x|#)\s*\d+\s*$/i', '', $raw) ?? $raw;

        $international = str_starts_with($raw, '+') || preg_match('/^\s*00/', $raw) === 1;
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if ($digits === '') {
            return null;
        }

        if ($international && ! str_starts_with($raw, '+')) {
            // "00" is the international call prefix, not part of the number.
            $digits = substr($digits, 2);
        }

        $home = $this->homeCountryCode;

        if ($international) {
            if (str_starts_with($digits, $home)) {
                $national = ltrim(substr($digits, strlen($home)), '0');

                return $this->accept($national);
            }

            return $this->accept($digits, '+');
        }

        if (str_starts_with($digits, '0')) {
            return $this->accept(ltrim($digits, '0'));
        }

        // Written without "+" or "00": 201001234567 is a country-code form.
        if (str_starts_with($digits, $home) && in_array(strlen($digits) - strlen($home), [9, 10], true)) {
            return $this->accept(substr($digits, strlen($home)));
        }

        return $this->accept($digits);
    }

    private function accept(string $digits, string $prefix = ''): ?string
    {
        if (strlen($digits) < $this->minDigits || strlen($digits) > 15) {
            return null;
        }

        if (preg_match('/^(\d)\1+$/', $digits) === 1) {
            return null;
        }

        return $prefix.$digits;
    }
}
