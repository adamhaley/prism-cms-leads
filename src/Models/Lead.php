<?php

declare(strict_types=1);

namespace PrismCms\Leads\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use PrismCms\Leads\Database\Factories\LeadFactory;
use PrismCms\Leads\Enums\LeadClassification;
use PrismCms\Leads\Enums\LeadStatus;

/**
 * An enquiry from any source (the contact form, later a chatbot or a phone webhook), created
 * through `LeadIntake`.
 *
 * @property int $id
 * @property string $source
 * @property ?string $form_type
 * @property Carbon $submitted_at
 * @property int $submission_count
 * @property ?string $name
 * @property ?string $email
 * @property ?string $phone
 * @property ?string $message
 * @property ?array<string, mixed> $raw_payload
 * @property ?bool $email_mx_valid
 * @property ?LeadClassification $classification
 * @property ?int $classification_confidence
 * @property ?string $classification_reason
 * @property ?LeadClassification $human_classification
 * @property ?Carbon $reviewed_at
 * @property ?Carbon $replied_at
 * @property LeadStatus $status
 */
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'raw_payload' => 'array',
            'email_mx_valid' => 'boolean',
            'classification' => LeadClassification::class,
            'classification_confidence' => 'integer',
            'classified_at' => 'datetime',
            'human_classification' => LeadClassification::class,
            'reviewed_at' => 'datetime',
            'replied_at' => 'datetime',
            'status' => LeadStatus::class,
        ];
    }

    protected static function newFactory(): LeadFactory
    {
        return LeadFactory::new();
    }

    /**
     * Leaves out spam: the owner's call when there is one, else the classifier's, so a lead the
     * owner rescued from the classifier's spam stays visible.
     */
    #[Scope]
    protected function notSpam(Builder $query): void
    {
        $spam = LeadClassification::Spam->value;

        $query->where(fn (Builder $query) => $query
            ->where('human_classification', '!=', $spam)
            ->orWhere(fn (Builder $query) => $query
                ->whereNull('human_classification')
                ->where(fn (Builder $query) => $query->whereNull('classification')->orWhere('classification', '!=', $spam))));
    }

    /**
     * Records the owner's decision. Valid, spam and unanswerable (and replied, which implies
     * valid) also become the lead's human classification, which the classifier learns from.
     */
    public function review(LeadStatus $status, ?int $reviewerId = null): void
    {
        $this->update([
            'status' => $status,
            'human_classification' => $status->decision() ?? $this->human_classification,
            'reviewed_by_user_id' => $reviewerId,
            'reviewed_at' => now(),
            'replied_at' => $status === LeadStatus::Replied ? now() : $this->replied_at,
        ]);
    }
}
