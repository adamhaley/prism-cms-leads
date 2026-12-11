<?php

declare(strict_types=1);

namespace PrismCms\Leads\Tests\Http;

use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Leads\Enums\LeadStatus;
use PrismCms\Leads\Http\Controllers\StoreLeadController;
use PrismCms\Leads\Http\Requests\StoreLeadRequest;
use PrismCms\Leads\Jobs\ClassifyLead;
use PrismCms\Leads\Models\Lead;
use PrismCms\Leads\Services\LeadIntake;
use PrismCms\Leads\Tests\TestCase;

#[CoversClass(StoreLeadController::class)]
#[CoversClass(StoreLeadRequest::class)]
#[CoversClass(LeadIntake::class)]
class StoreLeadTest extends TestCase
{
    private const array Submission = [
        'form' => 'contact',
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'message' => 'Could you review our retort process?',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    #[Test]
    public function it_stores_a_lead_for_classification(): void
    {
        $this->post(route('prism-leads.store'), self::Submission);

        $this->assertDatabaseHas('leads', [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'form_type' => 'contact',
            'status' => LeadStatus::PendingClassification->value,
        ]);
    }

    #[Test]
    public function it_queues_the_classification(): void
    {
        $this->post(route('prism-leads.store'), self::Submission);

        Queue::assertPushed(ClassifyLead::class);
    }

    #[Test]
    public function it_returns_to_the_form_that_was_sent(): void
    {
        $this->from('/about')
            ->post(route('prism-leads.store'), self::Submission)
            ->assertRedirect('/about#contact')
            ->assertSessionHas('prism-leads.sent', 'contact');
    }

    #[Test]
    public function it_requires_an_email_or_a_phone_number_when_the_form_shows_both(): void
    {
        config()->set('prism-leads.fields', ['name', 'email', 'phone', 'message']);

        $this->post(route('prism-leads.store'), [...self::Submission, 'email' => ''])
            ->assertSessionHasErrors(['email' => __('prism-leads::leads.validation.email_or_phone')], errorBag: 'prismLeads');
    }

    #[Test]
    public function it_accepts_a_phone_number_in_place_of_an_email(): void
    {
        config()->set('prism-leads.fields', ['name', 'email', 'phone', 'message']);

        $this->post(route('prism-leads.store'), [...self::Submission, 'email' => '', 'phone' => '555 0100'])
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function it_ignores_fields_the_form_does_not_show(): void
    {
        $this->post(route('prism-leads.store'), [...self::Submission, 'phone' => '555 0100']);

        $this->assertNull(Lead::query()->sole()->phone);
    }

    #[Test]
    public function it_rejects_a_filled_honeypot(): void
    {
        $this->post(route('prism-leads.store'), [...self::Submission, 'website' => 'https://spam.example']);

        $this->assertDatabaseCount('leads', 0);
    }

    #[Test]
    public function it_counts_a_repeated_submission_against_the_first(): void
    {
        $this->post(route('prism-leads.store'), self::Submission);
        $this->post(route('prism-leads.store'), self::Submission);

        $this->assertSame(2, Lead::query()->sole()->submission_count);
    }

    #[Test]
    public function it_answers_json_requests_with_the_thank_you(): void
    {
        $this->postJson(route('prism-leads.store'), self::Submission)
            ->assertCreated()
            ->assertJson(['message' => __('prism-leads::leads.form.sent')]);
    }
}
