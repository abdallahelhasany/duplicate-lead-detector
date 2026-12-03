<?php

namespace Tests\Feature;

use App\Actions\MergeLeads;
use App\Actions\RejectPair;
use App\Exceptions\PairStateException;
use App\Models\DuplicatePair;
use App\Models\Lead;
use App\Models\MergeLog;
use App\Models\User;
use App\Services\DuplicateDetector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Feature\Concerns\MakesLeads;
use Tests\TestCase;

class MergeTest extends TestCase
{
    use MakesLeads, RefreshDatabase;

    private function duplicates(): array
    {
        $a = $this->lead('Website', 'Ahmed Hassan', 'Al Nour Technology LLC', 'ahmed@nourtech.com', '+20 100 123 4567');
        $b = $this->lead('CRM', 'أحمد حسن', 'شركة النور للتقنية', null, '01001234567');
        app(DuplicateDetector::class)->detect();

        return [$a, $b, $this->pairOf($a, $b)];
    }

    public function test_a_merge_keeps_one_survivor_and_leaves_the_loser_visible_and_auditable(): void
    {
        [$a, $b, $pair] = $this->duplicates();
        $reviewer = User::factory()->reviewer()->create();

        $log = app(MergeLeads::class)->handle($pair, $a->id, $reviewer);

        $loser = $b->fresh();
        $this->assertSame(Lead::MERGED, $loser->status);
        $this->assertSame($a->id, $loser->merged_into_id);
        $this->assertNotNull($loser->merged_at);
        $this->assertSame(Lead::ACTIVE, $a->fresh()->status);
        $this->assertSame(2, Lead::count(), 'the losing record is not deleted');

        $this->assertSame($reviewer->id, $log->user_id);
        $this->assertSame($a->id, $log->survivor_id);
        $this->assertSame($b->id, $log->loser_id);
        $this->assertSame($pair->score, $log->score);
        $this->assertContains('phone', array_column($log->signals, 'code'));
        $this->assertSame('أحمد حسن', $log->loser_snapshot['name']);
        $this->assertSame(DuplicatePair::CONFIRMED, $pair->fresh()->status);
        $this->assertSame($reviewer->id, $pair->fresh()->decided_by);
    }

    public function test_the_survivor_is_filled_in_and_differing_values_are_kept_as_aliases(): void
    {
        $a = $this->lead('Website', 'Ahmed Hassan', null, 'ahmed@nourtech.com', '01001234567');
        $b = $this->lead('CRM', 'أحمد حسن', 'Al Nour Technology LLC', 'a.hassan@nourtech.com', '+20 100 123 4567');
        app(DuplicateDetector::class)->detect();

        $log = app(MergeLeads::class)->handle($this->pairOf($a, $b), $a->id, null);

        $survivor = $a->fresh();
        $this->assertSame('Al Nour Technology LLC', $survivor->company, 'a missing field is filled');
        $this->assertSame('ahmed@nourtech.com', $survivor->email, 'an existing value is not overwritten');
        $this->assertNotNull($survivor->company_key);

        $aliases = $survivor->aliases->mapWithKeys(fn ($x) => [$x->kind => $x->value]);
        $this->assertSame('a.hassan@nourtech.com', $aliases['email']);
        $this->assertSame('أحمد حسن', $aliases['name']);
        $this->assertArrayNotHasKey('phone', $aliases->all(), 'the same phone in another format is not an alias');
        $this->assertSame(['company' => 'Al Nour Technology LLC'], $log->folded['filled']);
        $this->assertCount(2, $log->folded['aliases']);
    }

    public function test_the_survivor_keeps_matching_on_what_it_absorbed(): void
    {
        [$a, $b, $pair] = $this->duplicates();
        app(MergeLeads::class)->handle($pair, $a->id, null);
        $third = $this->lead('Expo', 'Ahmed', 'Unrelated Co', null, '01001234567');

        app(DuplicateDetector::class)->detect([$third->id]);

        $this->assertNotNull($this->pairOf($a, $third));
        $this->assertNull($this->pairOf($b, $third), 'the merged lead is no longer a candidate');
    }

    public function test_merging_twice_is_idempotent(): void
    {
        [$a, $b, $pair] = $this->duplicates();

        $first = app(MergeLeads::class)->handle($pair, $a->id, null);
        $second = app(MergeLeads::class)->handle($pair->fresh(), $a->id, null);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, MergeLog::count());
        $this->assertSame(1, $a->fresh()->aliases()->where('kind', 'name')->count());
    }

    public function test_a_merge_is_transactional(): void
    {
        [$a, $b, $pair] = $this->duplicates();

        $this->app->bind(DuplicateDetector::class, fn () => new class extends DuplicateDetector
        {
            public function __construct() {}

            public function detect(?array $focus = null): int
            {
                throw new RuntimeException('rescan failed');
            }
        });

        try {
            app(MergeLeads::class)->handle($pair, $a->id, null);
            $this->fail('the merge should have failed');
        } catch (RuntimeException) {
        }

        $this->assertSame(Lead::ACTIVE, $b->fresh()->status);
        $this->assertNull($b->fresh()->merged_into_id);
        $this->assertSame(0, MergeLog::count());
        $this->assertSame(0, $a->fresh()->aliases()->count());
        $this->assertSame(DuplicatePair::PENDING, $pair->fresh()->status);
    }

    public function test_the_survivor_must_be_one_of_the_pair(): void
    {
        [$a, $b, $pair] = $this->duplicates();
        $stranger = $this->lead('Expo', 'Other', null, null, null);

        $this->expectException(PairStateException::class);
        app(MergeLeads::class)->handle($pair, $stranger->id, null);
    }

    public function test_a_rejected_pair_cannot_be_merged_and_a_merged_pair_cannot_be_rejected(): void
    {
        [$a, $b, $pair] = $this->duplicates();
        app(RejectPair::class)->handle($pair, null, 'Different branches');
        $this->assertSame('Different branches', $pair->fresh()->note);

        try {
            app(MergeLeads::class)->handle($pair->fresh(), $a->id, null);
            $this->fail('merge of a rejected pair should be refused');
        } catch (PairStateException) {
        }
        $this->assertSame(Lead::ACTIVE, $b->fresh()->status);

        [$c, $d, $second] = (function () {
            $c = $this->lead('Web', 'C', null, 'c@corp.com', null);
            $d = $this->lead('CRM', 'D', null, 'c@corp.com', null);
            app(DuplicateDetector::class)->detect();

            return [$c, $d, $this->pairOf($c, $d)];
        })();
        app(MergeLeads::class)->handle($second, $c->id, null);

        $this->expectException(PairStateException::class);
        app(RejectPair::class)->handle($second->fresh(), null);
    }

    public function test_rejecting_twice_is_harmless(): void
    {
        [$a, $b, $pair] = $this->duplicates();

        app(RejectPair::class)->handle($pair, null);
        $again = app(RejectPair::class)->handle($pair->fresh(), null);

        $this->assertSame(DuplicatePair::REJECTED, $again->status);
    }

    public function test_a_lead_already_merged_elsewhere_cannot_be_merged_again(): void
    {
        $a = $this->lead('Web', 'A', null, 'x@corp.com', null);
        $b = $this->lead('CRM', 'B', null, 'x@corp.com', null);
        $c = $this->lead('Expo', 'C', null, 'x@corp.com', null);
        app(DuplicateDetector::class)->detect();

        app(MergeLeads::class)->handle($this->pairOf($a, $b), $a->id, null);

        $this->assertNull($this->pairOf($b, $c)?->fresh(), 'open pairs of the merged lead were dropped');
        $leftover = $this->pairOf($a, $c);
        $this->assertNotNull($leftover, 'the survivor is re-scanned against the others');

        app(MergeLeads::class)->handle($leftover, $a->id, null);

        $this->assertSame(Lead::MERGED, $c->fresh()->status);
        $this->assertSame(2, MergeLog::count());
        $this->assertSame([], $this->openPairsInvolving($b));
    }

    public function test_a_rejection_of_the_loser_carries_over_to_the_survivor(): void
    {
        $a = $this->lead('Web', 'A', null, null, '01001234567');
        $b = $this->lead('CRM', 'B', null, 'shared@corp.com', '01001234567');
        $c = $this->lead('Expo', 'C', null, 'shared@corp.com', null);
        app(DuplicateDetector::class)->detect();
        $this->assertNull($this->pairOf($a, $c));

        app(RejectPair::class)->handle($this->pairOf($b, $c), null);
        app(MergeLeads::class)->handle($this->pairOf($a, $b), $a->id, null);

        // The survivor now carries B's email, which would match C again, but B and C were rejected.
        $carried = $this->pairOf($a, $c);
        $this->assertSame(DuplicatePair::REJECTED, $carried->status);
        $this->assertSame(0, app(DuplicateDetector::class)->detect());
        $this->assertSame([], $this->openPairsInvolving($c));
    }

    private function openPairsInvolving(Lead $lead): array
    {
        return DuplicatePair::query()->where('status', DuplicatePair::PENDING)
            ->where(fn ($q) => $q->where('lead_a_id', $lead->id)->orWhere('lead_b_id', $lead->id))
            ->pluck('id')->all();
    }
}
