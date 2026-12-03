<?php

namespace Tests\Feature;

use App\Matching\ClusterBuilder;
use App\Matching\DuplicateFinder;
use App\Matching\LeadProfile;
use App\Matching\Normalizers\CompanyNormalizer;
use PHPUnit\Framework\TestCase;

class DuplicateFinderTest extends TestCase
{
    public function test_every_pair_is_reported_once_with_the_lower_id_first(): void
    {
        $profiles = [
            new LeadProfile(9, phones: ['1001234567'], emails: ['a@x.com']),
            new LeadProfile(3, phones: ['1001234567'], emails: ['a@x.com']),
        ];

        $pairs = (new DuplicateFinder)->find($profiles);

        $this->assertCount(1, $pairs);
        $this->assertSame([3, 9], [$pairs[0]->a, $pairs[0]->b]);
    }

    public function test_pairs_are_ordered_by_score(): void
    {
        $profiles = [
            new LeadProfile(1, phones: ['1001234567']),
            new LeadProfile(2, phones: ['1001234567']),
            new LeadProfile(3, phones: ['1555666777'], emails: ['z@x.com']),
            new LeadProfile(4, phones: ['1555666777'], emails: ['z@x.com']),
        ];

        $pairs = (new DuplicateFinder)->find($profiles);

        $this->assertSame([[3, 4], [1, 2]], array_map(fn ($p) => [$p->a, $p->b], $pairs));
        $this->assertGreaterThan($pairs[1]->score->score, $pairs[0]->score->score);
    }

    public function test_focus_limits_the_scan_to_pairs_touching_those_leads(): void
    {
        $profiles = [
            new LeadProfile(1, phones: ['1001234567']),
            new LeadProfile(2, phones: ['1001234567']),
            new LeadProfile(3, phones: ['1555666777']),
            new LeadProfile(4, phones: ['1555666777']),
        ];

        $pairs = (new DuplicateFinder)->find($profiles, [3]);

        $this->assertSame([[3, 4]], array_map(fn ($p) => [$p->a, $p->b], $pairs));
    }

    public function test_leads_with_nothing_in_common_are_never_compared(): void
    {
        $profiles = [
            new LeadProfile(1, phones: ['1001234567']),
            new LeadProfile(2, phones: ['1555666777']),
            new LeadProfile(3),
        ];

        $this->assertSame([], (new DuplicateFinder)->find($profiles));
        $this->assertSame([], (new DuplicateFinder)->find([]));
    }

    public function test_company_variants_are_found_through_the_word_buckets(): void
    {
        $companies = new CompanyNormalizer;
        $profiles = [
            new LeadProfile(1, companies: [$companies->normalize('Al Nour Technology LLC')]),
            new LeadProfile(2, companies: [$companies->normalize('شركة النور للتقنية ش.م.م')]),
            new LeadProfile(3, companies: [$companies->normalize('Horizon Foods')]),
        ];

        $pairs = (new DuplicateFinder)->find($profiles);

        $this->assertCount(1, $pairs);
        $this->assertSame([1, 2], [$pairs[0]->a, $pairs[0]->b]);
    }

    public function test_a_lead_in_several_pairs_lands_in_exactly_one_cluster(): void
    {
        $clusters = (new ClusterBuilder)->build([[1, 2], [2, 3], [1, 3], [7, 8], [3, 9]]);

        $this->assertSame([[1, 2, 3, 9], [7, 8]], $clusters);
        $flat = array_merge(...$clusters);
        $this->assertSame($flat, array_values(array_unique($flat)));
    }

    public function test_pairs_that_only_touch_through_a_third_lead_still_form_one_cluster(): void
    {
        $this->assertSame([[4, 5, 6]], (new ClusterBuilder)->build([[6, 5], [4, 5]]));
        $this->assertSame([], (new ClusterBuilder)->build([]));
    }
}
