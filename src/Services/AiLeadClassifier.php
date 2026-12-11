<?php

declare(strict_types=1);

namespace PrismCms\Leads\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PrismCms\Leads\Ai\LeadClassifier;
use PrismCms\Leads\Contracts\ClassifiesLeads;
use PrismCms\Leads\Enums\LeadClassification;
use PrismCms\Leads\Models\Lead;

/**
 * The default classifier: asks the `LeadClassifier` agent (provider and model from config),
 * showing it the owner's past decisions as examples so it learns what this business counts as a
 * real enquiry.
 */
class AiLeadClassifier implements ClassifiesLeads
{
    private const int MaxExamples = 8;

    private const int MaxMatchingExamples = 3;

    private const int MaxCorrections = 3;

    private const int ExamplesPerDecision = 2;

    private const int MessageLimit = 1000;

    private const int ExampleMessageLimit = 300;

    /** Faked, or the provider has an API key. */
    public function isAvailable(): bool
    {
        return config('prism-leads.classifier.fake')
            || filled(config('ai.providers.'.config('prism-leads.classifier.provider').'.key'));
    }

    public function classify(Lead $lead): LeadVerdict
    {
        $response = LeadClassifier::make()->prompt(
            $this->prompt($lead, $this->examplesFor($lead)),
            provider: config('prism-leads.classifier.provider'),
            model: config('prism-leads.classifier.model'),
        );

        $confidence = $response['confidence'] ?? null;
        $reason = $response['reason'] ?? null;

        return new LeadVerdict(
            classification: LeadClassification::tryFrom((string) ($response['classification'] ?? ''))
                ?? LeadClassification::NeedsHuman,
            confidence: is_numeric($confidence) ? max(0, min(100, (int) $confidence)) : 0,
            reason: is_string($reason) ? $reason : 'The classifier gave no reason.',
        );
    }

    /** @param Collection<int, Lead> $examples */
    private function prompt(Lead $lead, Collection $examples): string
    {
        return sprintf(
            <<<'PROMPT'
            Classify this enquiry.

            The owner's past decisions are below, and each is correct. Use them to calibrate what
            this business counts as valid, spam or unanswerable, rather than copying one blindly.
            Decisions on the same name, email or message come first, because a sender often
            repeats a pattern the owner already judged. Weigh one heavily only when this message
            follows the same pattern: a shared name alone is common among real people.

            The owner's past decisions:
            %s

            Enquiry:
            Name: %s
            Email: %s
            Phone: %s
            Email domain accepts mail: %s
            Message: %s
            PROMPT,
            $this->formatExamples($examples),
            $lead->name ?? '(not given)',
            $lead->email ?? '(not given)',
            $lead->phone ?? '(not given)',
            match ($lead->email_mx_valid) {
                true => 'yes',
                false => 'no',
                null => 'no email given',
            },
            Str::limit((string) $lead->message, self::MessageLimit),
        );
    }

    /**
     * Decisions on the same sender or message first, however old, so a repeat spammer stays
     * recognised; then the owner's recent corrections of the classifier; then recent decisions
     * of each kind.
     *
     * @return Collection<int, Lead>
     */
    private function examplesFor(Lead $lead): Collection
    {
        $examples = $this->matchingExamples($lead)->merge(
            $this->reviewed($lead)
                ->whereNotNull('classification')
                ->whereColumn('classification', '!=', 'human_classification')
                ->latest('reviewed_at')
                ->limit(self::MaxCorrections)
                ->get(),
        );

        foreach ([LeadClassification::Valid, LeadClassification::Spam, LeadClassification::Unanswerable] as $decision) {
            $examples = $examples->merge(
                $this->reviewed($lead)
                    ->where('human_classification', $decision)
                    ->latest('reviewed_at')
                    ->limit(self::ExamplesPerDecision)
                    ->get(),
            );
        }

        return $examples->unique('id')->take(self::MaxExamples)->values();
    }

    /** @return Collection<int, Lead> */
    private function matchingExamples(Lead $lead): Collection
    {
        $fields = array_filter(
            ['email' => $lead->email, 'name' => $lead->name, 'message' => $lead->message],
            fn (?string $value): bool => filled($value),
        );

        if ($fields === []) {
            return new Collection;
        }

        return $this->reviewed($lead)
            ->where(function (Builder $query) use ($fields): void {
                foreach ($fields as $column => $value) {
                    $query->orWhere($column, $value);
                }
            })
            ->latest('reviewed_at')
            ->limit(self::MaxMatchingExamples)
            ->get();
    }

    /** @return Builder<Lead> the owner's decisions on other leads */
    private function reviewed(Lead $lead): Builder
    {
        return Lead::query()
            ->whereKeyNot($lead->id)
            ->whereNotNull('reviewed_at')
            ->whereNotNull('human_classification');
    }

    /** @param Collection<int, Lead> $examples */
    private function formatExamples(Collection $examples): string
    {
        if ($examples->isEmpty()) {
            return 'None yet.';
        }

        return $examples
            ->map(fn (Lead $example, int $index): string => sprintf(
                <<<'EXAMPLE'
                Example %d:
                Name: %s
                Email: %s
                Message: %s
                Classifier said: %s
                Owner's decision: %s
                EXAMPLE,
                $index + 1,
                $example->name ?? '(not given)',
                $example->email ?? '(not given)',
                Str::limit((string) $example->message, self::ExampleMessageLimit),
                $example->classification?->value ?? 'not classified',
                $example->human_classification?->value,
            ))
            ->implode("\n\n");
    }
}
