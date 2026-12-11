<?php

declare(strict_types=1);

namespace PrismCms\Leads\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use PrismCms\Leads\Enums\LeadClassification;
use PrismCms\Leads\Enums\LeadStatus;
use PrismCms\Leads\Models\Lead;

/** @extends Factory<Lead> */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'source' => 'website_form',
            'form_type' => 'contact',
            'submitted_at' => now(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'message' => fake()->paragraph(),
            'status' => LeadStatus::PendingReview,
        ];
    }

    public function pendingClassification(): static
    {
        return $this->state(['status' => LeadStatus::PendingClassification]);
    }

    /** A lead the owner has reviewed: the classifier learns from these. */
    public function reviewed(LeadClassification $decision, ?LeadClassification $classifierSaid = null): static
    {
        return $this->state([
            'classification' => $classifierSaid ?? $decision,
            'human_classification' => $decision,
            'reviewed_at' => now(),
            'status' => match ($decision) {
                LeadClassification::Spam => LeadStatus::Spam,
                LeadClassification::Unanswerable => LeadStatus::Unanswerable,
                default => LeadStatus::Valid,
            },
        ]);
    }
}
