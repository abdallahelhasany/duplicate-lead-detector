<?php

namespace Tests\Feature\Concerns;

use App\Models\DuplicatePair;
use App\Models\Lead;
use App\Services\LeadRegistrar;

trait MakesLeads
{
    protected function lead(string $source, ?string $name, ?string $company, ?string $email, ?string $phone): Lead
    {
        return app(LeadRegistrar::class)->create($source, compact('name', 'company', 'email', 'phone'));
    }

    protected function pairOf(Lead $a, Lead $b): ?DuplicatePair
    {
        [$x, $y] = DuplicatePair::ordered($a->id, $b->id);

        return DuplicatePair::query()->where('lead_a_id', $x)->where('lead_b_id', $y)->first();
    }
}
