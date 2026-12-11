<?php

declare(strict_types=1);

namespace PrismCms\Leads\Services;

use PrismCms\Leads\Enums\LeadStatus;
use PrismCms\Leads\Jobs\ClassifyLead;
use PrismCms\Leads\Models\Lead;

/**
 * The one way a lead is created, whatever its source, so every source gets the same duplicate
 * check, classification and notification.
 */
class LeadIntake
{
    /**
     * Stores the enquiry and queues its classification. The same enquiry sent again (a double
     * submit, a refresh) only counts against the first, so it isn't classified or emailed twice.
     */
    public function record(string $source, ?string $formType, LeadIntakeData $data): Lead
    {
        $fields = [
            'name' => $data->name,
            'email' => $data->email,
            'phone' => $data->phone,
            'message' => $data->message,
        ];

        $duplicate = Lead::query()->where($fields)->latest('id')->first();

        if ($duplicate !== null) {
            $duplicate->increment('submission_count');

            return $duplicate;
        }

        $lead = Lead::query()->create([
            ...$fields,
            'source' => $source,
            'form_type' => $formType,
            'submitted_at' => now(),
            'raw_payload' => $data->rawPayload,
            'status' => LeadStatus::PendingClassification,
        ]);

        ClassifyLead::dispatch($lead->id)->afterCommit();

        return $lead;
    }
}
