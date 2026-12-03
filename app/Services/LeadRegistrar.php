<?php

namespace App\Services;

use App\Models\Lead;

class LeadRegistrar
{
    public function __construct(private readonly LeadProfiler $profiler) {}

    /**
     * @param  array{name?: ?string, company?: ?string, email?: ?string, phone?: ?string}  $attributes
     */
    public function create(string $source, array $attributes, ?int $scanRunId = null): Lead
    {
        $clean = [
            'name' => $this->blankToNull($attributes['name'] ?? null),
            'company' => $this->blankToNull($attributes['company'] ?? null),
            'email' => $this->blankToNull($attributes['email'] ?? null),
            'phone' => $this->blankToNull($attributes['phone'] ?? null),
        ];

        return Lead::create([
            'source' => $source,
            'status' => Lead::ACTIVE,
            'scan_run_id' => $scanRunId,
            ...$clean,
            ...$this->profiler->keys($clean),
        ]);
    }

    /** Recomputes the indexed keys after a lead's fields changed. */
    public function refreshKeys(Lead $lead): void
    {
        $lead->fill($this->profiler->keys($lead->only(['name', 'company', 'email', 'phone'])))->save();
    }

    private function blankToNull(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
