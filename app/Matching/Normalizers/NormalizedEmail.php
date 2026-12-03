<?php

namespace App\Matching\Normalizers;

final readonly class NormalizedEmail
{
    public function __construct(
        public string $address,
        public string $domain,
        public bool $freeMail,
    ) {}

    /** The domain only when it can identify an organisation. */
    public function organisationDomain(): ?string
    {
        return $this->freeMail ? null : $this->domain;
    }
}
