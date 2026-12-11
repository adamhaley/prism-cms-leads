<?php

declare(strict_types=1);

namespace PrismCms\Leads\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use PrismCms\Leads\Contracts\ClassifiesLeads;
use PrismCms\Leads\Enums\LeadStatus;
use PrismCms\Leads\Models\Lead;
use PrismCms\Leads\Notifications\LeadReceived;
use PrismCms\Leads\Services\EmailDomainChecker;
use PrismCms\Models\SiteSetting;
use Throwable;

/**
 * Classifies a new lead, then emails it to the owner unless it is spam or unanswerable. Without
 * a classifier, or when classifying fails, the lead waits for review and is emailed anyway, so
 * no enquiry is lost.
 */
class ClassifyLead implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(public int $leadId) {}

    /** @return list<int> seconds before each retry */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function uniqueId(): string
    {
        return (string) $this->leadId;
    }

    public function handle(ClassifiesLeads $classifier, EmailDomainChecker $emailDomainChecker): void
    {
        $lead = Lead::query()->find($this->leadId);

        if ($lead?->status !== LeadStatus::PendingClassification) {
            return;
        }

        $lead->email_mx_valid = $lead->email !== null ? $emailDomainChecker->acceptsMail($lead->email) : null;
        $lead->status = LeadStatus::PendingReview;

        if ($classifier->isAvailable()) {
            $verdict = $classifier->classify($lead);
            $lead->fill([
                'classification' => $verdict->classification,
                'classification_confidence' => $verdict->confidence,
                'classification_reason' => $verdict->reason,
                'classified_at' => now(),
            ]);
        }

        $lead->save();

        if ($lead->classification?->notifiesOwner() ?? true) {
            $this->notifyOwner($lead);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $lead = Lead::query()->find($this->leadId);

        if ($lead?->status !== LeadStatus::PendingClassification) {
            return;
        }

        $lead->update([
            'status' => LeadStatus::PendingReview,
            'classification_reason' => 'Classification failed: '.($exception?->getMessage() ?? 'unknown error'),
        ]);
        $this->notifyOwner($lead);
    }

    private function notifyOwner(Lead $lead): void
    {
        $address = config('prism-leads.notify') ?: SiteSetting::current()->contact_email;

        if (blank($address)) {
            Log::warning('A new lead was not emailed: set prism-leads.notify or the contact email in Site settings.', ['lead' => $lead->id]);

            return;
        }

        Notification::route('mail', $address)->notify(new LeadReceived($lead));
    }
}
