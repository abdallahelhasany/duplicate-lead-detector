<?php

namespace Tests\Feature;

use App\Models\DuplicatePair;
use App\Models\Lead;
use App\Models\ScanRun;
use App\Models\User;
use App\Services\CsvLeadParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Feature\Concerns\MakesLeads;
use Tests\TestCase;

class CsvScanTest extends TestCase
{
    use MakesLeads, RefreshDatabase;

    public function test_the_parser_reads_commas_semicolons_bom_blank_lines_and_arabic_headings(): void
    {
        $parser = new CsvLeadParser;

        $comma = $parser->parse("name,company,email,phone\nAhmed,Nour,a@x.com,0100 123 4567\n\n\"Smith, John\",\"Acme, Inc\",,\n");
        $this->assertCount(2, $comma['rows']);
        $this->assertSame('Smith, John', $comma['rows'][1]['name']);
        $this->assertNull($comma['rows'][1]['email']);

        $semi = $parser->parse("\xEF\xBB\xBFname;company;email;phone\nAhmed;Nour;a@x.com;01001234567\n");
        $this->assertSame('Ahmed', $semi['rows'][0]['name']);

        $arabic = $parser->parse("الاسم,الشركة,البريد,التليفون\nأحمد,النور,a@x.com,01001234567\n");
        $this->assertSame('النور', $arabic['rows'][0]['company']);
        $this->assertSame('01001234567', $arabic['rows'][0]['phone']);
    }

    public function test_the_parser_reports_unusable_input(): void
    {
        $parser = new CsvLeadParser;

        $this->assertSame([], $parser->parse('')['rows']);
        $this->assertSame([], $parser->parse("foo,bar\n1,2\n")['rows']);
        $this->assertStringContainsString('header but no rows', $parser->parse("name,phone\n")['errors'][0]['message']);

        $mixed = $parser->parse("name,company,email,phone\nOk,Co,,\n,,,\n,  ,,\n");
        $this->assertCount(1, $mixed['rows']);
    }

    public function test_a_reviewer_can_scan_pasted_csv_and_sees_pairs_against_existing_leads(): void
    {
        $existing = $this->lead('CRM', 'Ahmed Hassan', 'Al Nour Technology LLC', null, '+20 100 123 4567');
        $user = User::factory()->reviewer()->create();
        $csv = "name,company,email,phone\nأحمد حسن,شركة النور للتقنية,,01001234567\nSomeone Else,Horizon Foods,x@horizon.com,0155 000 1111\n";

        $response = $this->actingAs($user)->post(route('scan.store'), ['source' => 'Trade show', 'csv' => $csv]);

        $run = ScanRun::firstOrFail();
        $response->assertRedirect(route('scan.show', $run));
        $this->assertSame(2, $run->leads_created);
        $this->assertSame(1, $run->pairs_found);
        $this->assertSame($user->id, $run->user_id);
        $this->assertSame(2, Lead::where('source', 'Trade show')->count());

        $this->actingAs($user)->get(route('scan.show', $run))
            ->assertOk()->assertSee('Trade show')->assertSee('Same phone')->assertSee('Same company name');
        $this->assertNotNull($this->pairOf($existing, Lead::where('source', 'Trade show')->first()));
    }

    public function test_duplicates_inside_the_pasted_file_are_found_too(): void
    {
        $user = User::factory()->reviewer()->create();
        $csv = "name,company,email,phone\nA,Alpha,k@corp.com,\nB,Alpha Co,K@Corp.com,\n";

        $this->actingAs($user)->post(route('scan.store'), ['source' => 'List', 'csv' => $csv])->assertRedirect();

        $this->assertSame(1, DuplicatePair::count());
    }

    public function test_rows_with_data_only_in_unknown_columns_are_skipped_and_listed_with_their_line(): void
    {
        $user = User::factory()->reviewer()->create();
        $csv = "name,company,email,phone,notes\nA,Alpha,,,ok\n,,,,only a note\n";

        $this->actingAs($user)->post(route('scan.store'), ['source' => 'List', 'csv' => $csv]);

        $run = ScanRun::firstOrFail();
        $this->assertSame(1, $run->leads_created);
        $this->assertSame(1, $run->rows_skipped);
        $this->assertSame(3, $run->skipped[0]['line']);
        $this->actingAs($user)->get(route('scan.show', $run))->assertSee('line 3');
    }

    public function test_an_uploaded_file_works_and_an_unreadable_csv_is_a_validation_error(): void
    {
        $user = User::factory()->reviewer()->create();
        $file = UploadedFile::fake()->createWithContent('leads.csv', "name,email\nA,a@corp.com\nB,a@corp.com\n");

        $this->actingAs($user)->post(route('scan.store'), ['source' => 'Upload', 'file' => $file])->assertRedirect();
        $this->assertSame(2, Lead::count());

        $this->actingAs($user)->from(route('scan.create'))
            ->post(route('scan.store'), ['source' => 'Bad', 'csv' => "foo,bar\n1,2\n"])
            ->assertRedirect(route('scan.create'))->assertSessionHasErrors('csv');
        $this->actingAs($user)->post(route('scan.store'), ['csv' => 'name'])->assertSessionHasErrors('source');
        $this->assertSame(2, Lead::count());
    }

    public function test_a_viewer_cannot_scan(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer)->post(route('scan.store'), ['source' => 'X', 'csv' => "name\nA\n"])->assertForbidden();
        $this->actingAs($viewer)->post(route('scan.rescan'))->assertForbidden();
        $this->assertSame(0, Lead::count());
    }
}
