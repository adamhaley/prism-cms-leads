<?php

declare(strict_types=1);

namespace PrismCms\Leads\Services;

/**
 * One enquiry as a source hands it over, before it is stored.
 */
readonly class LeadIntakeData
{
    /** @param ?array<string, mixed> $rawPayload what the source sent, for reference */
    public function __construct(
        public ?string $name = null,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $message = null,
        public ?array $rawPayload = null,
    ) {}
}
