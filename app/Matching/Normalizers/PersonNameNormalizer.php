<?php

namespace App\Matching\Normalizers;

/**
 * Contact names: same skeleton keys as companies, no glossary and no legal
 * noise words, only honorifics are dropped.
 */
final class PersonNameNormalizer
{
    private const HONORIFICS = ['mr', 'mrs', 'ms', 'dr', 'eng', 'prof', 'م', 'د', 'دكتور', 'مهندس', 'استاذ', 'السيد', 'السيده', 'ابن', 'bin', 'ibn', 'abu', 'el', 'al'];

    public function __construct(private readonly Transliterator $transliterator = new Transliterator) {}

    public function normalize(?string $raw): ?NormalizedText
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $text = ArabicText::clean($raw);
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? $text;
        $skip = array_map(ArabicText::clean(...), self::HONORIFICS);

        $tokens = [];
        foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if (in_array($word, $skip, true)) {
                continue;
            }
            if (str_starts_with($word, 'ال') && mb_strlen($word) > 3) {
                $word = mb_substr($word, 2);
            }
            $skeleton = $this->transliterator->skeleton($word);
            if ($skeleton !== '') {
                $tokens[] = $skeleton;
            }
        }

        return $tokens === [] ? null : new NormalizedText(trim($raw), $tokens);
    }
}
