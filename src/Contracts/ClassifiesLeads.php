<?php

declare(strict_types=1);

namespace PrismCms\Leads\Contracts;

use PrismCms\Leads\Models\Lead;
use PrismCms\Leads\Services\LeadVerdict;

/**
 * Decides what a lead is. The driver is `prism-leads.classifier.driver`: the AI classifier by
 * default, or any class implementing this, so a site can swap in its own classifier service.
 */
interface ClassifiesLeads
{
    /** Whether the classifier can run now; when it can't, leads wait for review unclassified. */
    public function isAvailable(): bool;

    /** The lead arrives with `email_mx_valid` already checked. */
    public function classify(Lead $lead): LeadVerdict;
}
