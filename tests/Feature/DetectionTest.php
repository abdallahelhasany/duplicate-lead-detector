<?php

namespace Tests\Feature;

use App\Models\DuplicatePair;
use App\Services\ClusterService;
use App\Services\DuplicateDetector;
use App\Services\SourceStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\MakesLeads;
use Tests\TestCase;

class DetectionTest extends TestCase
{
    use MakesLeads, RefreshDatabase;

    public function test_the_same_phone_in_three_formats_is_found_across_sources(): void
    {
        $a = $this->lead('Website', 'Ahmed', 'Nour Tech', null, '+20 100 123 4567');
        $b = $this->lead('CRM', 'Ahmed', 'Other', null, '01001234567');
        $c = $this->lead('Expo', 'Ahmed', 'Another', null, '00201001234567');

        app(DuplicateDetector::class)->detect();

        $this->assertNotNull($this->pairOf($a, $b));
        $this->assertNotNull($this->pairOf($a, $c));
        $this->assertNotNull($this->pairOf($b, $c));
        $this->assertSame('1001234567', $a->fresh()->phone_key);
    }

    public function test_gmail_dot_and_plus_addresses_match_but_two_gmail_users_do_not(): void
    {
        $a = $this->lead('Web', 'Mona', null, 'mona.adel@gmail.com', null);
        $b = $this->lead('CRM', 'M. Adel', null, 'monaadel+promo@gmail.com', null);
        $other = $this->lead('CRM', 'Hany', null, 'hany.fouad@gmail.com', null);

        app(DuplicateDetector::class)->detect();

        $this->assertNotNull($this->pairOf($a, $b));
        $this->assertNull($this->pairOf($a, $other));
        $this->assertNull($this->pairOf($b, $other));
    }

    public function test_an_arabic_and_an_english_company_name_are_paired_with_reasons(): void
    {
        $en = $this->lead('Web', 'Ahmed Hassan', 'Al Nour Technology LLC', 'a@nourtech.com', null);
        $ar = $this->lead('CRM', 'أحمد حسن', 'شركة النور للتقنية ش.م.م', 'b@nourtech.com', null);

        app(DuplicateDetector::class)->detect();

        $pair = $this->pairOf($en, $ar);
        $this->assertNotNull($pair);
        $this->assertGreaterThanOrEqual(0.80, $pair->score);
        $this->assertEqualsCanonicalizing(['domain', 'company', 'contact'], array_column($pair->reasons, 'code'));
        $this->assertSame(DuplicatePair::PENDING, $pair->status);
    }

    public function test_a_short_or_empty_phone_does_not_produce_a_false_match(): void
    {
        $a = $this->lead('Web', 'A', 'Alpha Studio', null, '12345');
        $b = $this->lead('CRM', 'B', 'Beta Mills', null, '12345');
        $c = $this->lead('CRM', 'C', 'Gamma Works', null, '');
        $d = $this->lead('CRM', 'D', 'Omega Plastics', null, null);

        app(DuplicateDetector::class)->detect();

        $this->assertSame(0, DuplicatePair::count());
        $this->assertNull($a->fresh()->phone_key);
    }

    public function test_running_detection_again_does_not_duplicate_proposals(): void
    {
        $this->lead('Web', 'A', null, 'x@corp.com', null);
        $this->lead('CRM', 'B', null, 'x@corp.com', null);

        $this->assertSame(1, app(DuplicateDetector::class)->detect());
        $this->assertSame(0, app(DuplicateDetector::class)->detect());
        $this->assertSame(1, DuplicatePair::count());
    }

    public function test_a_rejected_pair_is_not_proposed_again(): void
    {
        $a = $this->lead('Web', 'A', null, 'x@corp.com', '01001234567');
        $b = $this->lead('CRM', 'B', null, 'x@corp.com', '01001234567');
        app(DuplicateDetector::class)->detect();

        $pair = $this->pairOf($a, $b);
        $pair->update(['status' => DuplicatePair::REJECTED]);

        $this->assertSame(0, app(DuplicateDetector::class)->detect());
        $this->assertSame(DuplicatePair::REJECTED, $this->pairOf($a, $b)->fresh()->status);
        $this->assertSame(0, app(ClusterService::class)->open()->count());
    }

    public function test_the_same_lead_is_not_reported_twice_across_clusters(): void
    {
        $a = $this->lead('Web', 'A', null, 'x@corp.com', '01001234567');
        $b = $this->lead('CRM', 'B', null, 'x@corp.com', '01111111112');
        $c = $this->lead('Expo', 'C', null, null, '01111111112');
        $d = $this->lead('Expo', 'D', null, 'solo@other.com', '01555000111');
        $e = $this->lead('Expo', 'E', null, 'solo@other.com', null);
        app(DuplicateDetector::class)->detect();

        $clusters = app(ClusterService::class)->open();

        $this->assertCount(2, $clusters);
        $ids = $clusters->flatMap(fn ($c) => $c['leads']->pluck('id'))->all();
        $this->assertSame($ids, array_values(array_unique($ids)));
        $this->assertEqualsCanonicalizing([$a->id, $b->id, $c->id], $clusters->first(fn ($c) => $c['leads']->count() === 3)['leads']->pluck('id')->all());
    }

    public function test_stats_count_surplus_duplicates_per_source(): void
    {
        $this->lead('Website', 'A', null, 'x@corp.com', null);
        $this->lead('CRM', 'B', null, 'x@corp.com', null);
        $this->lead('CRM', 'C', null, 'unique@elsewhere.com', null);
        app(DuplicateDetector::class)->detect();

        $rows = app(SourceStats::class)->bySource()->keyBy('source');

        $this->assertSame(0, $rows['Website']['duplicates']);
        $this->assertSame(1, $rows['CRM']['duplicates']);
        $this->assertSame(2, $rows['CRM']['leads']);
        $this->assertSame(50.0, $rows['CRM']['rate']);
    }

    public function test_stats_on_an_empty_database_do_not_divide_by_zero(): void
    {
        $this->assertCount(0, app(SourceStats::class)->bySource());
        $this->assertSame(0, app(DuplicateDetector::class)->detect());
    }
}
