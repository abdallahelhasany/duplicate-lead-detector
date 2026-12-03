<?php

namespace App\Matching\Normalizers;

/**
 * Normalises company names across Arabic and English forms.
 *
 * Steps: clean letters and digits, drop legal forms and filler words
 * (LLC, Co., Ltd, ش.م.م, شركة, "for", "the"), strip the Arabic article, map
 * common business words through a bilingual glossary (technology and تقنية
 * share a key), and reduce every other word to a phonetic skeleton.
 */
final class CompanyNormalizer
{
    /** Keys that are canonical business words, grouped by variants in both languages. */
    private const GLOSSARY = [
        'tkn' => ['tech', 'technology', 'technologies', 'technical', 'تقنيه', 'تقنية', 'تقنيات', 'تكنولوجيا', 'تكنولوجي'],
        'swf' => ['software', 'softwares', 'برمجيات', 'سوفتوير'],
        'trd' => ['trading', 'trade', 'trades', 'تجاره', 'تجارة', 'تجاريه', 'تجارية'],
        'sol' => ['solution', 'solutions', 'حلول', 'حل'],
        'srv' => ['service', 'services', 'خدمات', 'خدمه', 'خدمة'],
        'eng' => ['engineering', 'engineer', 'engineers', 'هندسه', 'هندسة', 'هندسيه', 'هندسية', 'مهندسين'],
        'con' => ['construction', 'constructions', 'contracting', 'contractors', 'مقاولات', 'انشاءات', 'تشييد'],
        'inv' => ['investment', 'investments', 'invest', 'استثمار', 'استثمارات'],
        'rst' => ['estate', 'estates', 'property', 'properties', 'real estate', 'عقارات', 'عقاريه', 'عقارية', 'عقار'],
        'mkt' => ['marketing', 'تسويق'],
        'frm' => ['pharma', 'pharmaceutical', 'pharmaceuticals', 'pharmacy', 'ادويه', 'ادوية', 'دوائيه', 'دوائية'],
        'ind' => ['industry', 'industries', 'industrial', 'صناعات', 'صناعه', 'صناعة', 'صناعيه', 'صناعية'],
        'ntl' => ['international', 'intl', 'عالميه', 'عالمية', 'دوليه', 'دولية'],
        'elc' => ['electronics', 'electric', 'electrical', 'كهرباء', 'كهربائيه', 'كهربائية', 'الكترونيات'],
        'lgs' => ['logistics', 'shipping', 'لوجستيات', 'شحن'],
        'med' => ['medical', 'health', 'healthcare', 'طبيه', 'طبية', 'طبي', 'صحه', 'صحة'],
        'edu' => ['education', 'academy', 'training', 'تعليم', 'تدريب', 'اكاديميه', 'اكاديمية'],
        'cai' => ['cairo', 'القاهره', 'القاهرة'],
        'fod' => ['food', 'foods', 'اغذيه', 'اغذية', 'غذائيه', 'غذائية'],
    ];

    /** Legal forms and filler that say nothing about which company it is. */
    private const NOISE = [
        'al', 'el', 'the', 'for', 'of', 'and', 'co', 'company', 'corp', 'corporation',
        'llc', 'ltd', 'limited', 'inc', 'incorporated', 'plc', 'sae', 'group', 'holding',
        'holdings', 'est', 'establishment', 'gmbh', 'fze', 'fzco',
        'شركه', 'شركة', 'موسسه', 'مؤسسة', 'مجموعه', 'مجموعة', 'قابضه', 'قابضة', 'شمم', 'شذمم', 'شمق', 'ذمم', 'و', 'في',
    ];

    /** @var array<string, string> */
    private array $glossary = [];

    /** @var array<string, true> */
    private array $noise = [];

    public function __construct(private readonly Transliterator $transliterator = new Transliterator)
    {
        foreach (self::GLOSSARY as $key => $variants) {
            foreach ($variants as $variant) {
                $this->glossary[ArabicText::clean($variant)] = $key;
            }
        }
        foreach (self::NOISE as $word) {
            $this->noise[ArabicText::clean($word)] = true;
        }
    }

    public function normalize(?string $raw): ?NormalizedText
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $text = ArabicText::clean($raw);
        $text = str_replace(['&', '+'], ' and ', $text);
        $text = preg_replace('/(?<=\b\p{L})\.(?=\p{L}\b|\s|$)/u', '', $text) ?? $text;
        $text = str_replace('.', '', $text);
        $text = preg_replace('/\breal\s+estate\b/u', 'estate', $text) ?? $text;
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? $text;

        $tokens = [];
        foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $token = $this->token($word);
            if ($token !== null && $token !== '') {
                $tokens[] = $token;
            }
        }

        if ($tokens === []) {
            return null;
        }

        return new NormalizedText(trim($raw), $tokens);
    }

    private function token(string $word): ?string
    {
        if (isset($this->noise[$word])) {
            return null;
        }

        $word = $this->stripArabicArticle($word);

        if (isset($this->noise[$word])) {
            return null;
        }
        if (isset($this->glossary[$word])) {
            return $this->glossary[$word];
        }

        if (preg_match('/^[a-z]+$/', $word) === 1 && strlen($word) > 3 && ! str_ends_with($word, 'ss') && str_ends_with($word, 's')) {
            $singular = substr($word, 0, -1);
            if (isset($this->glossary[$singular])) {
                return $this->glossary[$singular];
            }
            $word = $singular;
        }

        $skeleton = $this->transliterator->skeleton($word);

        return $skeleton === '' ? null : $skeleton;
    }

    private function stripArabicArticle(string $word): string
    {
        foreach (['وال', 'بال', 'لل', 'ال'] as $prefix) {
            if (str_starts_with($word, $prefix) && mb_strlen($word) > mb_strlen($prefix) + 1) {
                return mb_substr($word, mb_strlen($prefix));
            }
        }

        return $word;
    }
}
