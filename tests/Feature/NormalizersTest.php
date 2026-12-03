<?php

namespace Tests\Feature;

use App\Matching\Normalizers\CompanyNormalizer;
use App\Matching\Normalizers\EmailNormalizer;
use App\Matching\Normalizers\PersonNameNormalizer;
use App\Matching\Normalizers\PhoneNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NormalizersTest extends TestCase
{
    public function test_the_three_egyptian_phone_formats_normalise_to_the_same_value(): void
    {
        $phones = new PhoneNormalizer;

        $this->assertSame('1001234567', $phones->normalize('+20 100 123 4567'));
        $this->assertSame('1001234567', $phones->normalize('01001234567'));
        $this->assertSame('1001234567', $phones->normalize('00201001234567'));
    }

    #[DataProvider('equivalentPhones')]
    public function test_other_ways_of_writing_the_same_number_match(string $raw): void
    {
        $this->assertSame('1001234567', (new PhoneNormalizer)->normalize($raw));
    }

    public static function equivalentPhones(): array
    {
        return [
            'country code without plus' => ['201001234567'],
            'dashes' => ['0100-123-4567'],
            'brackets and spaces' => ['(+20) 100 123 4567'],
            'redundant trunk zero' => ['+20 (0) 100 123 4567'],
            'arabic indic digits' => ['٠١٠٠١٢٣٤٥٦٧'],
            'extension dropped' => ['01001234567 ext 12'],
            'surrounding text spacing' => ['  010 0123 4567  '],
        ];
    }

    public function test_short_empty_and_degenerate_phones_are_not_usable_keys(): void
    {
        $phones = new PhoneNormalizer;

        foreach ([null, '', '   ', '123', '12345', '0100', 'n/a', '00000000000', '1111111111'] as $raw) {
            $this->assertNull($phones->normalize($raw), 'expected no key for '.var_export($raw, true));
        }
    }

    public function test_a_foreign_number_keeps_its_country_code_and_cannot_collide_with_an_egyptian_one(): void
    {
        $phones = new PhoneNormalizer;

        $this->assertSame('+14155550123', $phones->normalize('+1 (415) 555-0123'));
        $this->assertSame('+14155550123', $phones->normalize('001 415 555 0123'));
        $this->assertNotSame($phones->normalize('+20 100 123 4567'), $phones->normalize('+44 100 123 4567'));
    }

    public function test_gmail_dots_plus_tags_and_case_are_folded(): void
    {
        $emails = new EmailNormalizer(['gmail.com']);

        $this->assertSame('monaadel@gmail.com', $emails->normalize('Mona.Adel@Gmail.com')->address);
        $this->assertSame('monaadel@gmail.com', $emails->normalize('mona.adel+promo@gmail.com')->address);
        $this->assertSame('monaadel@gmail.com', $emails->normalize('monaadel@googlemail.com')->address);
        $this->assertSame('monaadel@gmail.com', $emails->normalize('Mona Adel <MONA.ADEL@gmail.com>')->address);
    }

    public function test_dots_are_kept_for_other_providers_but_plus_tags_are_still_folded(): void
    {
        $emails = new EmailNormalizer;

        $this->assertSame('a.b@corp.com', $emails->normalize('A.B+sales@corp.com')->address);
        $this->assertNotSame($emails->normalize('a.b@corp.com')->address, $emails->normalize('ab@corp.com')->address);
    }

    public function test_free_mail_domains_are_not_an_organisation_domain(): void
    {
        $emails = new EmailNormalizer(['gmail.com', 'yahoo.com']);

        $this->assertNull($emails->normalize('x@gmail.com')->organisationDomain());
        $this->assertTrue($emails->normalize('x@yahoo.com')->freeMail);
        $this->assertSame('nourtech.com', $emails->normalize('x@www.nourtech.com')->organisationDomain());
    }

    public function test_invalid_emails_are_rejected(): void
    {
        $emails = new EmailNormalizer;

        foreach ([null, '', 'plain', 'a@b', 'a@@b.com', '@b.com', 'a b@c.com'] as $raw) {
            $this->assertNull($emails->normalize($raw), 'expected no email for '.var_export($raw, true));
        }
    }

    public function test_arabic_and_english_company_forms_share_a_key(): void
    {
        $companies = new CompanyNormalizer;

        $keys = array_map(fn ($name) => $companies->normalize($name)->key(), [
            'Al Nour Technology LLC',
            'شركة النور للتقنية ش.م.م',
            'El-Nour Tech Co.',
            'AL NOUR TECHNOLOGIES L.L.C.',
        ]);

        $this->assertCount(1, array_unique($keys), implode(' | ', $keys));
    }

    public function test_company_suffixes_and_filler_words_are_dropped(): void
    {
        $companies = new CompanyNormalizer;

        $this->assertSame($companies->normalize('Horizon Foods')->key(), $companies->normalize('The Horizon Foods Company Ltd.')->key());
        $this->assertSame($companies->normalize('مصر للأدوية')->key(), $companies->normalize('Misr Pharma')->key());
    }

    public function test_different_businesses_keep_different_keys(): void
    {
        $companies = new CompanyNormalizer;

        $this->assertNotSame($companies->normalize('Delta Engineering')->key(), $companies->normalize('Delta Trading')->key());
    }

    public function test_blank_or_suffix_only_company_names_have_no_key(): void
    {
        $companies = new CompanyNormalizer;

        $this->assertNull($companies->normalize(null));
        $this->assertNull($companies->normalize('   '));
        $this->assertNull($companies->normalize('LLC'));
        $this->assertNull($companies->normalize('شركة ش.م.م'));
    }

    public function test_person_names_match_across_scripts_and_spellings(): void
    {
        $people = new PersonNameNormalizer;

        $this->assertSame($people->normalize('Mohamed Ali')->key(), $people->normalize('محمد علي')->key());
        $this->assertSame($people->normalize('Muhammad Aly')->key(), $people->normalize('Mohamed Ali')->key());
        $this->assertSame($people->normalize('Dr. Ahmed Hassan')->key(), $people->normalize('Ahmed Hassan')->key());
    }
}
