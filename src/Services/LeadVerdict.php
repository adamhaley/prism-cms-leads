<?php

declare(strict_types=1);

namespace PrismCms\Leads\Services;

use PrismCms\Leads\Enums\LeadClassification;

/**
 * A classifier's answer for one lead.
 */
readonly class LeadVerdict
{
    /** @param int $confidence 0 to 100 */
    public function __construct(
        public LeadClassification $classification,
        public int $confidence,
        public string $reason,
    ) {}
}
