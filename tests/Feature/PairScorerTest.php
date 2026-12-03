<?php

namespace Tests\Feature;

use App\Matching\LeadProfile;
use App\Matching\MatchingConfig;
use App\Matching\Normalizers\CompanyNormalizer;
use App\Matching\Normalizers\NormalizedText;
use App\Matching\PairScorer;
use App\Matching\StringSimilarity;
use PHPUnit\Framework\TestCase;

/**
 * The matcher is tested directly with fixtures: no database, no HTTP, every
 * expected score written out.
 */
class PairScorerTest extends TestCase
{
    private function company(string $name): NormalizedText
    {
        return (new CompanyNormalizer)->normalize($name);
    }

    public function test_same_phone_alone_scores_point_nine_and_is_a_duplicate(): void
    {
        $scorer = new PairScorer;
        $result = $scorer->score(
            new LeadProfile(1, phones: ['1001234567']),
            new LeadProfile(2, phones: ['1001234567']),
        );

        $this->assertSame(0.90, $result->score);
        $this->assertSame(['phone'], array_column($result->reasons, 'code'));
        $this->assertTrue($scorer->isDuplicate($result));
    }

    public function test_a_phone_sitting_in_a_merged_leads_alias_list_still_matches(): void
    {
        $result = (new PairScorer)->score(
            new LeadProfile(1, phones: ['1001234567', '1222334455']),
            new LeadProfile(2, phones: ['1222334455']),
        );

        $this->assertTrue($result->has('phone'));
    }

    public function test_two_different_gmail_users_are_not_merged_on_domain_alone(): void
    {
        // Free-mail domains never reach the profile as organisation domains.
        $result = (new PairScorer)->score(
            new LeadProfile(1, emails: ['karim.said@gmail.com'], domains: []),
            new LeadProfile(2, emails: ['hany@gmail.com'], domains: []),
        );

        $this->assertTrue($result->isEmpty());
        $this->assertSame(0.0, $result->score);
    }

    public function test_a_shared_company_domain_alone_is_weak_evidence(): void
    {
        $scorer = new PairScorer;
        $result = $scorer->score(
            new LeadProfile(1, domains: ['nourtech.com']),
            new LeadProfile(2, domains: ['nourtech.com']),
        );

        $this->assertSame(0.45, $result->score);
        $this->assertFalse($scorer->isDuplicate($result));
    }

    public function test_an_arabic_and_an_english_company_name_score_above_the_threshold(): void
    {
        $scorer = new PairScorer;
        $result = $scorer->score(
            new LeadProfile(1, companies: [$this->company('Al Nour Technology LLC')]),
            new LeadProfile(2, companies: [$this->company('شركة النور للتقنية ش.م.م')]),
        );

        $this->assertSame(0.95, $result->score);
        $this->assertTrue($scorer->isDuplicate($result));
        $this->assertSame(1.0, $result->reasons[0]['similarity']);
    }

    public function test_a_misspelled_company_still_matches_with_a_fuzzy_score(): void
    {
        $result = (new PairScorer)->score(
            new LeadProfile(1, companies: [$this->company('Horizon Foods')]),
            new LeadProfile(2, companies: [$this->company('Horizen Food')]),
        );

        $this->assertTrue($result->has('company'));
    }

    public function test_unrelated_companies_sharing_one_word_do_not_match(): void
    {
        $scorer = new PairScorer;

        $this->assertTrue($scorer->score(
            new LeadProfile(1, companies: [$this->company('Delta Engineering')]),
            new LeadProfile(2, companies: [$this->company('Delta Trading')]),
        )->isEmpty());

        $this->assertFalse($scorer->score(
            new LeadProfile(1, companies: [$this->company('Nile')]),
            new LeadProfile(2, companies: [$this->company('Nile Pharma')]),
        )->has('company'));
    }

    public function test_the_fuzzy_name_threshold_boundary_is_inclusive(): void
    {
        $scorer = new PairScorer(new MatchingConfig(nameThreshold: 0.85));
        $base = 'bcdfgklmnrstxzbcdfgk'; // 20 characters

        $threeEdits = new NormalizedText('B', [substr($base, 0, 17).'zzz']);
        $fourEdits = new NormalizedText('C', [substr($base, 0, 16).'zzzz']);
        $original = new NormalizedText('A', [$base]);

        $this->assertSame(0.85, StringSimilarity::ratio($base, $threeEdits->tokens[0]));
        $this->assertSame(0.8, StringSimilarity::ratio($base, $fourEdits->tokens[0]));

        $atBoundary = $scorer->score(new LeadProfile(1, companies: [$original]), new LeadProfile(2, companies: [$threeEdits]));
        $belowBoundary = $scorer->score(new LeadProfile(1, companies: [$original]), new LeadProfile(2, companies: [$fourEdits]));

        $this->assertTrue($atBoundary->has('company'));
        $this->assertSame(0.85, $atBoundary->score);
        $this->assertFalse($belowBoundary->has('company'));
    }

    public function test_the_pair_threshold_boundary_is_inclusive(): void
    {
        $profiles = [new LeadProfile(1, emails: ['a@b.com']), new LeadProfile(2, emails: ['a@b.com'])];

        $atThreshold = new PairScorer(new MatchingConfig(threshold: 0.90));
        $this->assertTrue($atThreshold->isDuplicate($atThreshold->score(...$profiles)));

        $above = new PairScorer(new MatchingConfig(threshold: 0.91));
        $this->assertFalse($above->isDuplicate($above->score(...$profiles)));
    }

    public function test_signals_combine_and_never_reach_certainty(): void
    {
        $scorer = new PairScorer;
        $company = $this->company('Sun Software');
        $result = $scorer->score(
            new LeadProfile(1, phones: ['1009998888'], emails: ['a@sunsoft.io'], domains: ['sunsoft.io'], companies: [$company]),
            new LeadProfile(2, phones: ['1009998888'], emails: ['a@sunsoft.io'], domains: ['sunsoft.io'], companies: [$company]),
        );

        $this->assertSame(0.99, $result->score);
        $this->assertSame(['phone', 'email', 'domain', 'company'], array_column($result->reasons, 'code'));
    }

    public function test_a_contact_name_adds_weight_but_cannot_flag_a_pair_alone(): void
    {
        $scorer = new PairScorer;
        $name = new NormalizedText('Samir Gad', ['smr', 'gd']);

        $alone = $scorer->score(new LeadProfile(1, contacts: [$name]), new LeadProfile(2, contacts: [$name]));
        $this->assertSame(0.40, $alone->score);
        $this->assertFalse($scorer->isDuplicate($alone));
    }

    public function test_an_empty_profile_scores_nothing(): void
    {
        $result = (new PairScorer)->score(new LeadProfile(1), new LeadProfile(2));

        $this->assertTrue($result->isEmpty());
        $this->assertSame(0.0, $result->score);
    }

    public function test_similarity_helpers_do_not_divide_by_zero(): void
    {
        $this->assertSame(0.0, StringSimilarity::ratio('', 'x'));
        $this->assertSame(1.0, StringSimilarity::ratio('', ''));
        $this->assertSame(0.0, StringSimilarity::tokenSet([], ['a']));
        $this->assertSame(0.0, StringSimilarity::tokenSet(['a'], []));
        $this->assertSame(1.0, StringSimilarity::tokenSet(['a', 'b'], ['b', 'a']));
    }
}
