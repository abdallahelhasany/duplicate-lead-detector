<?php

namespace App\Matching\Normalizers;

/**
 * Reduces a word, in Arabic or Latin letters, to a consonant skeleton so that
 * "Mohamed", "Muhammad" and "محمد" all become "mhmd" and "Nour" and "نور"
 * both become "nr". It is a matching key, not a transliteration to display.
 */
final class Transliterator
{
    private const ARABIC = [
        'ب' => 'b', 'ت' => 't', 'ث' => 't', 'ج' => 'g', 'ح' => 'h', 'خ' => 'k',
        'د' => 'd', 'ذ' => 'z', 'ر' => 'r', 'ز' => 'z', 'س' => 's', 'ش' => 'x',
        'ص' => 's', 'ض' => 'd', 'ط' => 't', 'ظ' => 'z', 'غ' => 'g', 'ف' => 'f',
        'ق' => 'k', 'ك' => 'k', 'ل' => 'l', 'م' => 'm', 'ن' => 'n', 'ه' => 'h',
        // Vowel-like letters and the ain carry no consonant weight here.
        'ا' => '', 'و' => '', 'ي' => '', 'ع' => '', 'ء' => '', 'ة' => '',
    ];

    private const DIGRAPHS = [
        'sh' => 'x', 'ch' => 'x', 'kh' => 'k', 'th' => 't', 'ph' => 'f',
        'gh' => 'g', 'dh' => 'd', 'ck' => 'k',
    ];

    private const LATIN = [
        'c' => 'k', 'q' => 'k', 'j' => 'g', 'v' => 'f', 'p' => 'b',
    ];

    public function skeleton(string $token): string
    {
        $out = '';

        if (preg_match('/\p{Arabic}/u', $token) === 1) {
            foreach (mb_str_split($token) as $char) {
                if (isset(self::ARABIC[$char])) {
                    $out .= self::ARABIC[$char];
                } elseif (preg_match('/[a-z0-9]/', $char) === 1) {
                    $out .= $char;
                }
            }

            return $this->collapse($out);
        }

        $token = preg_replace('/[^a-z0-9]/', '', strtr($token, self::DIGRAPHS)) ?? '';
        foreach (str_split($token) as $char) {
            if (str_contains('aeiouyw', $char)) {
                continue;
            }
            $out .= self::LATIN[$char] ?? $char;
        }

        return $this->collapse($out);
    }

    private function collapse(string $skeleton): string
    {
        return preg_replace('/(.)\1+/', '$1', $skeleton) ?? $skeleton;
    }
}
