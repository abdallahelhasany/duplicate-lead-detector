<?php

namespace App\Matching\Normalizers;

/**
 * Canonical form of an email address: lowercase, "+tag" removed, and for
 * gmail the dots in the local part are ignored (as Google does).
 */
final class EmailNormalizer
{
    /** @param  list<string>  $freeMailDomains */
    public function __construct(private readonly array $freeMailDomains = []) {}

    public static function fromConfig(): self
    {
        return new self((array) config('duplicates.free_mail_domains', []));
    }

    public function normalize(?string $raw): ?NormalizedEmail
    {
        if ($raw === null) {
            return null;
        }

        $raw = mb_strtolower(trim($raw), 'UTF-8');
        // "Name <a@b.com>" and "mailto:" forms.
        if (preg_match('/<([^<>]+)>/', $raw, $m) === 1) {
            $raw = trim($m[1]);
        }
        $raw = preg_replace('/^mailto:/', '', $raw) ?? $raw;

        if (substr_count($raw, '@') !== 1) {
            return null;
        }

        [$local, $domain] = explode('@', $raw);
        $domain = rtrim($domain, '.');

        if ($local === '' || $domain === '' || ! str_contains($domain, '.') || preg_match('/\s/', $raw) === 1) {
            return null;
        }

        if (str_starts_with($domain, 'www.')) {
            $domain = substr($domain, 4);
        }

        $isGmail = in_array($domain, ['gmail.com', 'googlemail.com'], true);
        if ($isGmail) {
            $domain = 'gmail.com';
        }

        $plus = strpos($local, '+');
        if ($plus !== false && $plus > 0) {
            $local = substr($local, 0, $plus);
        }

        if ($isGmail) {
            $local = str_replace('.', '', $local);
        }

        if ($local === '') {
            return null;
        }

        return new NormalizedEmail(
            $local.'@'.$domain,
            $domain,
            in_array($domain, $this->freeMailDomains, true),
        );
    }
}
