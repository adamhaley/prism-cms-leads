<?php

declare(strict_types=1);

namespace PrismCms\Leads\Tests\Models;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Leads\Enums\LeadClassification;
use PrismCms\Leads\Enums\LeadStatus;
use PrismCms\Leads\Models\Lead;
use PrismCms\Leads\Tests\TestCase;

#[CoversClass(Lead::class)]
class LeadTest extends TestCase
{
    #[Test]
    public function marking_a_lead_spam_records_the_owners_decision(): void
    {
        $lead = Lead::factory()->create(['classification' => LeadClassification::Valid]);

        $lead->review(LeadStatus::Spam);

        $this->assertSame(LeadClassification::Spam, $lead->refresh()->human_classification);
    }

    #[Test]
    public function marking_a_lead_replied_counts_it_as_valid(): void
    {
        $lead = Lead::factory()->create();

        $lead->review(LeadStatus::Replied);

        $this->assertSame([LeadClassification::Valid, true], [$lead->refresh()->human_classification, $lead->replied_at !== null]);
    }

    #[Test]
    public function not_spam_keeps_a_lead_the_owner_rescued_from_the_classifiers_spam(): void
    {
        Lead::factory()->create(['classification' => LeadClassification::Spam]);
        $rescued = Lead::factory()->reviewed(LeadClassification::Valid, classifierSaid: LeadClassification::Spam)->create();
        Lead::factory()->reviewed(LeadClassification::Spam, classifierSaid: LeadClassification::Valid)->create();
        $unclassified = Lead::factory()->create();

        $this->assertEqualsCanonicalizing([$rescued->id, $unclassified->id], Lead::query()->notSpam()->pluck('id')->all());
    }
}
