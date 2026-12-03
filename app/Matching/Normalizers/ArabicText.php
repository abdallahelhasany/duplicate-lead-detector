<?php

namespace App\Matching\Normalizers;

/**
 * Low-level text clean-up shared by the name normalisers: case, accents,
 * Arabic letter variants, diacritics and digit systems.
 */
final class ArabicText
{
    private const LATIN_ACCENTS = [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'å' => 'a',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n', 'ß' => 'ss',
    ];

    private const ARABIC_LETTERS = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
        'ى' => 'ي', 'ئ' => 'ي', 'ؤ' => 'و',
        'ک' => 'ك', 'ی' => 'ي', 'ە' => 'ه',
    ];

    private const DIGITS = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    public static function digitsToAscii(string $text): string
    {
        return strtr($text, self::DIGITS);
    }

    /**
     * Lowercase, strip accents, tashkeel and tatweel, unify Arabic letter
     * variants and digits. The result contains only letters, digits, spaces
     * and punctuation.
     */
    public static function clean(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');
        $text = self::digitsToAscii($text);
        $text = strtr($text, self::LATIN_ACCENTS);
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text) ?? $text;

        return strtr($text, self::ARABIC_LETTERS);
    }
}
