<?php

declare(strict_types=1);

namespace PrismCms\Leads\Tests\Jobs;

use Illuminate\Support\Facades\Notification;
use Laravel\Ai\Prompts\AgentPrompt;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Leads\Ai\LeadClassifier;
use PrismCms\Leads\Contracts\ClassifiesLeads;
use PrismCms\Leads\Enums\LeadClassification;
use PrismCms\Leads\Enums\LeadStatus;
use PrismCms\Leads\Jobs\ClassifyLead;
use PrismCms\Leads\Models\Lead;
use PrismCms\Leads\Notifications\LeadReceived;
use PrismCms\Leads\Services\AiLeadClassifier;
use PrismCms\Leads\Services\EmailDomainChecker;
use PrismCms\Leads\Services\LeadVerdict;
use PrismCms\Leads\Tests\TestCase;
use PrismCms\Models\SiteSetting;
use RuntimeException;

#[CoversClass(ClassifyLead::class)]
#[CoversClass(AiLeadClassifier::class)]
#[CoversClass(LeadClassifier::class)]
class ClassifyLeadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        SiteSetting::current()->update(['contact_email' => 'owner@example.com']);
        // No DNS lookups in tests.
        $this->mock(EmailDomainChecker::class)->allows('acceptsMail')->andReturnTrue();
    }

    #[Test]
    public function it_records_the_classifiers_answer(): void
    {
        $this->withClassifierKey();
        LeadClassifier::fake([['classification' => 'spam', 'confidence' => 97, 'reason' => 'An SEO pitch.']]);
        $lead = Lead::factory()->pendingClassification()->create();

        ClassifyLead::dispatchSync($lead->id);

        $this->assertSame(
            [LeadClassification::Spam, 97, 'An SEO pitch.', LeadStatus::PendingReview],
            [$lead->refresh()->classification, $lead->classification_confidence, $lead->classification_reason, $lead->status],
        );
    }

    #[Test]
    public function it_emails_a_valid_lead_to_the_contact_email(): void
    {
        $this->withClassifierKey();
        LeadClassifier::fake([['classification' => 'valid', 'confidence' => 90, 'reason' => 'A real enquiry.']]);
        $lead = Lead::factory()->pendingClassification()->create();

        ClassifyLead::dispatchSync($lead->id);

        Notification::assertSentOnDemand(LeadReceived::class, fn ($notification, $channels, $notifiable): bool => $notifiable->routes['mail'] === 'owner@example.com');
    }

    #[Test]
    public function it_does_not_email_spam(): void
    {
        $this->withClassifierKey();
        LeadClassifier::fake([['classification' => 'spam', 'confidence' => 97, 'reason' => 'An SEO pitch.']]);

        ClassifyLead::dispatchSync(Lead::factory()->pendingClassification()->create()->id);

        Notification::assertNothingSent();
    }

    #[Test]
    public function without_an_api_key_it_emails_the_lead_unclassified(): void
    {
        LeadClassifier::fake();
        $lead = Lead::factory()->pendingClassification()->create();

        ClassifyLead::dispatchSync($lead->id);

        LeadClassifier::assertNeverPrompted();
        $this->assertSame(LeadStatus::PendingReview, $lead->refresh()->status);
        Notification::assertSentOnDemandTimes(LeadReceived::class, 1);
    }

    #[Test]
    public function the_fake_classifier_works_without_an_api_key(): void
    {
        config()->set('prism-leads.classifier.fake', true);
        LeadClassifier::fake([['classification' => 'valid', 'confidence' => 90, 'reason' => 'Canned.']]);
        $lead = Lead::factory()->pendingClassification()->create();

        ClassifyLead::dispatchSync($lead->id);

        $this->assertSame(LeadClassification::Valid, $lead->refresh()->classification);
    }

    #[Test]
    public function a_failed_classification_leaves_the_lead_for_review_and_emails_it(): void
    {
        $lead = Lead::factory()->pendingClassification()->create();

        (new ClassifyLead($lead->id))->failed(new RuntimeException('Provider down'));

        $this->assertSame(LeadStatus::PendingReview, $lead->refresh()->status);
        Notification::assertSentOnDemandTimes(LeadReceived::class, 1);
    }

    #[Test]
    public function it_skips_a_lead_that_is_already_classified(): void
    {
        $this->withClassifierKey();
        LeadClassifier::fake();

        ClassifyLead::dispatchSync(Lead::factory()->create()->id);

        LeadClassifier::assertNeverPrompted();
    }

    #[Test]
    public function it_shows_the_classifier_the_owners_past_decisions(): void
    {
        $this->withClassifierKey();
        LeadClassifier::fake([['classification' => 'spam', 'confidence' => 90, 'reason' => 'Matches a past decision.']]);
        Lead::factory()->reviewed(LeadClassification::Spam, classifierSaid: LeadClassification::Valid)->create(['message' => 'Buy backlinks today']);
        $lead = Lead::factory()->pendingClassification()->create();

        ClassifyLead::dispatchSync($lead->id);

        LeadClassifier::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains($prompt->prompt, 'Buy backlinks today'));
    }

    #[Test]
    public function it_describes_the_business_from_config(): void
    {
        config()->set('prism-leads.business', 'We fix bicycles in Leeds.');

        $this->assertStringContainsString('We fix bicycles in Leeds.', (string) LeadClassifier::make()->instructions());
    }

    #[Test]
    public function it_uses_the_classifier_named_in_config(): void
    {
        config()->set('prism-leads.classifier.driver', KeywordClassifier::class);
        $lead = Lead::factory()->pendingClassification()->create(['message' => 'Cheap backlinks']);

        ClassifyLead::dispatchSync($lead->id);

        $this->assertSame(LeadClassification::Spam, $lead->refresh()->classification);
    }
}

/** A site's own classifier, standing in for a dedicated classifier service. */
class KeywordClassifier implements ClassifiesLeads
{
    public function isAvailable(): bool
    {
        return true;
    }

    public function classify(Lead $lead): LeadVerdict
    {
        return str_contains((string) $lead->message, 'backlinks')
            ? new LeadVerdict(LeadClassification::Spam, 100, 'Mentions backlinks.')
            : new LeadVerdict(LeadClassification::Valid, 50, 'No keywords.');
    }
}
