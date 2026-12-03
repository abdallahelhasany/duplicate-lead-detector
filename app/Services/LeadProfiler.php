<?php

namespace App\Services;

use App\Matching\LeadProfile;
use App\Matching\Normalizers\CompanyNormalizer;
use App\Matching\Normalizers\EmailNormalizer;
use App\Matching\Normalizers\PersonNameNormalizer;
use App\Matching\Normalizers\PhoneNormalizer;
use App\Models\Lead;

/**
 * Bridges stored leads and the database-free matcher: computes the indexed
 * normalised keys for a lead and builds its match profile.
 */
class LeadProfiler
{
    public function __construct(
        private readonly PhoneNormalizer $phones,
        private readonly EmailNormalizer $emails,
        private readonly CompanyNormalizer $companies,
        private readonly PersonNameNormalizer $people,
    ) {}

    /**
     * @param  array{name?: ?string, company?: ?string, email?: ?string, phone?: ?string}  $attributes
     * @return array{phone_key: ?string, email_key: ?string, email_domain: ?string, company_key: ?string}
     */
    public function keys(array $attributes): array
    {
        $email = $this->emails->normalize($attributes['email'] ?? null);
        $company = $this->companies->normalize($attributes['company'] ?? null);

        return [
            'phone_key' => $this->phones->normalize($attributes['phone'] ?? null),
            'email_key' => $email?->address,
            'email_domain' => $email?->organisationDomain(),
            'company_key' => $company?->key(),
        ];
    }

    /** The lead's own values plus anything folded into it from merged leads. */
    public function profile(Lead $lead): LeadProfile
    {
        $lead->loadMissing('aliases');

        $phones = [$lead->phone];
        $emails = [$lead->email];
        $companies = [$lead->company];
        $contacts = [$lead->name];
        foreach ($lead->aliases as $alias) {
            match ($alias->kind) {
                'phone' => $phones[] = $alias->value,
                'email' => $emails[] = $alias->value,
                'company' => $companies[] = $alias->value,
                'name' => $contacts[] = $alias->value,
                default => null,
            };
        }

        $phoneKeys = [];
        foreach ($phones as $phone) {
            if (($key = $this->phones->normalize($phone)) !== null) {
                $phoneKeys[$key] = true;
            }
        }

        $emailKeys = [];
        $domains = [];
        foreach ($emails as $raw) {
            if (($email = $this->emails->normalize($raw)) !== null) {
                $emailKeys[$email->address] = true;
                if ($email->organisationDomain() !== null) {
                    $domains[$email->organisationDomain()] = true;
                }
            }
        }

        return new LeadProfile(
            id: $lead->id,
            source: $lead->source,
            phones: array_map('strval', array_keys($phoneKeys)),
            emails: array_map('strval', array_keys($emailKeys)),
            domains: array_map('strval', array_keys($domains)),
            companies: array_values(array_filter(array_map($this->companies->normalize(...), $companies))),
            contacts: array_values(array_filter(array_map($this->people->normalize(...), $contacts))),
        );
    }
}
