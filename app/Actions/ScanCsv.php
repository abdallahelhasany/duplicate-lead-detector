<?php

namespace App\Actions;

use App\Models\ScanRun;
use App\Models\User;
use App\Services\CsvLeadParser;
use App\Services\DuplicateDetector;
use App\Services\LeadRegistrar;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Imports a CSV of leads under a source label and looks for duplicates among
 * the new rows and against everything already stored.
 */
class ScanCsv
{
    public function __construct(
        private readonly CsvLeadParser $parser,
        private readonly LeadRegistrar $registrar,
        private readonly DuplicateDetector $detector,
    ) {}

    public function handle(string $csv, string $source, ?User $user): ScanRun
    {
        $parsed = $this->parser->parse($csv);

        if ($parsed['rows'] === []) {
            throw ValidationException::withMessages([
                'csv' => $parsed['errors'][0]['message'] ?? 'No usable rows were found.',
            ]);
        }

        return DB::transaction(function () use ($parsed, $source, $user) {
            $run = ScanRun::create([
                'user_id' => $user?->id,
                'source' => $source,
                'rows_total' => count($parsed['rows']) + count($parsed['errors']),
                'leads_created' => 0,
                'rows_skipped' => count($parsed['errors']),
                'skipped' => $parsed['errors'] ?: null,
            ]);

            $ids = [];
            foreach ($parsed['rows'] as $row) {
                $ids[] = $this->registrar->create($source, $row, $run->id)->id;
            }

            $run->update([
                'leads_created' => count($ids),
                'pairs_found' => $this->detector->detect($ids),
            ]);

            return $run;
        });
    }
}
