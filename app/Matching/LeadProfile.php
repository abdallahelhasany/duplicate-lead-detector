<?php

namespace App\Matching;

use App\Matching\Normalizers\NormalizedText;

/**
 * Everything the matcher knows about one lead, already normalised. A lead
 * that absorbed others carries their phones, emails and names too.
 */
final readonly class LeadProfile
{
    /**
     * @param  list<string>  $phones  normalised phone keys
     * @param  list<string>  $emails  canonical email addresses
     * @param  list<string>  $domains  organisation domains (free-mail excluded)
     * @param  list<NormalizedText>  $companies
     * @param  list<NormalizedText>  $contacts
     */
    public function __construct(
        public int $id,
        public string $source = '',
        public array $phones = [],
        public array $emails = [],
        public array $domains = [],
        public array $companies = [],
        public array $contacts = [],
    ) {}
}
