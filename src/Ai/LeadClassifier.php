<?php

declare(strict_types=1);

namespace PrismCms\Leads\Ai;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use PrismCms\Leads\Enums\LeadClassification;
use Stringable;

/**
 * Sorts an enquiry into valid, spam, unanswerable or needs-human, for the business the site
 * describes in `prism-leads.business`.
 */
class LeadClassifier implements Agent, HasStructuredOutput
{
    use Promptable;

    public function instructions(): Stringable|string
    {
        $business = config('prism-leads.business') ?: 'The business is '.config('app.name').'.';

        return <<<INSTRUCTIONS
        You classify enquiries sent through a business's website contact form.

        {$business}

        Classes:
        - valid: a genuine enquiry from someone interested in the business's services.
        - spam: bot-generated link drops, unrelated marketing or SEO pitches, or automated noise.
        - unanswerable: a real message, but not one the business can act on (job applications,
          vendor solicitations, personal messages unrelated to its services).
        - needs_human: ambiguous, fragmented, or not safe to classify confidently.

        Rules:
        - Be conservative: use needs_human when uncertain rather than guessing.
        - Only classify; do not draft a reply.
        - For a sparse enquiry (little or no message), weigh the email address: a plausible
          human name in the local part, especially one like the submitted name, suggests a real
          person; a random local part is a negative signal. It is one input among several.
        - The email domain check (whether the domain accepts mail at all) is a weaker signal: it
          can rule out an obviously fake domain, but a passing check does not make an enquiry
          genuine.
        INSTRUCTIONS;
    }

    /** @return array<string, mixed> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'classification' => $schema->string()
                ->enum(array_column(LeadClassification::cases(), 'value'))
                ->required(),
            'confidence' => $schema->integer()->min(0)->max(100)->required(),
            'reason' => $schema->string()->required(),
        ];
    }
}
