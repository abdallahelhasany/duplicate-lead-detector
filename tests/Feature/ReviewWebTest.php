<?php

namespace Tests\Feature;

use App\Models\DuplicatePair;
use App\Models\Lead;
use App\Models\MergeLog;
use App\Models\User;
use App\Services\DuplicateDetector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\MakesLeads;
use Tests\TestCase;

class ReviewWebTest extends TestCase
{
    use MakesLeads, RefreshDatabase;

    private function pair(): DuplicatePair
    {
        $a = $this->lead('Website', 'Ahmed Hassan', 'Al Nour Technology LLC', 'ahmed@nourtech.com', '+20 100 123 4567');
        $b = $this->lead('CRM', 'أحمد حسن', 'شركة النور للتقنية ش.م.م', null, '01001234567');
        app(DuplicateDetector::class)->detect();

        return $this->pairOf($a, $b);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        foreach (['dashboard', 'clusters.index', 'pairs.index', 'leads.index', 'scan.create', 'audit.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
        $this->post(route('pairs.reject', 1))->assertRedirect(route('login'));
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create(['email' => 'rev@example.test', 'role' => 'reviewer']);

        $this->post(route('login.store'), ['email' => 'rev@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), ['email' => 'rev@example.test', 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_the_pages_render_with_a_cluster_its_reasons_and_the_house_theme(): void
    {
        $pair = $this->pair();
        $user = User::factory()->reviewer()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('Abdallah Elhasany')->assertSee('عبدالله الحسني')->assertSee('Duplicates per source');
        $this->actingAs($user)->get(route('clusters.index'))->assertOk()
            ->assertSee('Cluster of 2 leads')->assertSee('Same phone')->assertSee('Same company name');
        $this->actingAs($user)->get(route('pairs.index'))->assertOk()->assertSee('Review');
        $this->actingAs($user)->get(route('pairs.show', $pair))->assertOk()
            ->assertSee('Why these were matched')->assertSee('1001234567')->assertSee('شركة النور للتقنية ش.م.م');
        $this->actingAs($user)->get(route('leads.index', ['q' => 'نور']))->assertOk()->assertSee('أحمد حسن');
        $this->actingAs($user)->get(route('scan.create'))->assertOk();
    }

    public function test_a_reviewer_merges_and_the_loser_stays_visible_as_merged(): void
    {
        $pair = $this->pair();
        $user = User::factory()->reviewer()->create();

        $response = $this->actingAs($user)->post(route('pairs.merge', $pair), ['survivor_id' => $pair->lead_a_id]);

        $response->assertRedirect(route('leads.show', $pair->lead_a_id));
        $this->assertSame(1, MergeLog::count());

        $this->actingAs($user)->get(route('leads.show', $pair->lead_b_id))->assertOk()
            ->assertSee('This lead was merged into')->assertSee('أحمد حسن');
        $this->actingAs($user)->get(route('leads.show', $pair->lead_a_id))->assertOk()
            ->assertSee('Merge history')->assertSee($user->name);
        $this->actingAs($user)->get(route('audit.index'))->assertOk()->assertSee($user->name)->assertSee('Same phone');
        $this->actingAs($user)->get(route('leads.index', ['status' => 'merged']))->assertOk()->assertSee('merged into #'.$pair->lead_a_id);
        $this->actingAs($user)->get(route('clusters.index'))->assertOk()->assertSee('No open duplicate clusters');
    }

    public function test_double_submitting_a_merge_is_harmless(): void
    {
        $pair = $this->pair();
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->post(route('pairs.merge', $pair), ['survivor_id' => $pair->lead_a_id]);
        $this->actingAs($user)->post(route('pairs.merge', $pair), ['survivor_id' => $pair->lead_a_id])->assertRedirect();

        $this->assertSame(1, MergeLog::count());
    }

    public function test_the_survivor_must_belong_to_the_pair(): void
    {
        $pair = $this->pair();
        $other = $this->lead('Expo', 'X', null, null, null);
        $user = User::factory()->reviewer()->create();

        $this->actingAs($user)->post(route('pairs.merge', $pair), ['survivor_id' => $other->id])->assertSessionHasErrors('survivor_id');
        $this->actingAs($user)->post(route('pairs.merge', $pair), [])->assertSessionHasErrors('survivor_id');
        $this->assertSame(0, MergeLog::count());
    }

    public function test_rejecting_removes_the_pair_from_the_queue_for_good(): void
    {
        $pair = $this->pair();
        $user = User::factory()->reviewer()->create();

        $this->actingAs($user)->post(route('pairs.reject', $pair), ['note' => 'Different branch'])->assertRedirect(route('pairs.index'));

        $this->assertSame(DuplicatePair::REJECTED, $pair->fresh()->status);
        $this->actingAs($user)->post(route('scan.rescan'))->assertRedirect(route('pairs.index'));
        $this->assertSame(0, DuplicatePair::where('status', DuplicatePair::PENDING)->count());
        $this->actingAs($user)->get(route('pairs.index', ['status' => 'rejected']))->assertOk()->assertSee('Rejected (1)');
    }

    public function test_a_viewer_can_read_everything_but_not_decide(): void
    {
        $pair = $this->pair();
        $viewer = User::factory()->create();

        $this->actingAs($viewer)->get(route('pairs.show', $pair))->assertOk()
            ->assertDontSee('Reject pair')->assertDontSee('and merge the other into it');
        $this->actingAs($viewer)->post(route('pairs.merge', $pair), ['survivor_id' => $pair->lead_a_id])->assertForbidden();
        $this->actingAs($viewer)->post(route('pairs.reject', $pair))->assertForbidden();

        $this->assertSame(DuplicatePair::PENDING, $pair->fresh()->status);
        $this->assertSame(0, MergeLog::count());
        $this->actingAs($viewer)->get(route('audit.index'))->assertOk();
    }

    public function test_a_merged_pair_shows_a_merge_record_and_offers_no_actions(): void
    {
        $pair = $this->pair();
        $user = User::factory()->reviewer()->create();
        $this->actingAs($user)->post(route('pairs.merge', $pair), ['survivor_id' => $pair->lead_b_id]);

        $this->actingAs($user)->get(route('pairs.show', $pair))->assertOk()
            ->assertSee('Merge record')->assertDontSee('Reject pair');
        $this->actingAs($user)->post(route('pairs.reject', $pair))->assertForbidden();
    }

    public function test_the_dashboard_counts_and_empty_states_render(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('No leads yet');
        $this->actingAs($user)->get(route('clusters.index'))->assertOk()->assertSee('No open duplicate clusters');
        $this->actingAs($user)->get(route('leads.index'))->assertOk()->assertSee('No leads match');
        $this->actingAs($user)->get(route('pairs.index', ['status' => 'bogus']))->assertOk();
    }

    public function test_unknown_pages_use_the_themed_error_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/leads/9999')->assertNotFound()
            ->assertSee('Page not found')->assertSee('عبدالله الحسني');
        $this->actingAs(User::factory()->create())->post(route('scan.store'), [])->assertForbidden()->assertSee('Not allowed');
    }

    public function test_pairs_between_leads_that_are_gone_are_not_listed_as_clusters(): void
    {
        $pair = $this->pair();
        Lead::query()->whereKey($pair->lead_b_id)->update(['status' => Lead::MERGED]);

        $this->actingAs(User::factory()->create())->get(route('clusters.index'))->assertSee('No open duplicate clusters');
    }
}
