<?php

declare(strict_types=1);

namespace PrismCms\Leads\Tests\Filament;

use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Leads\Enums\LeadClassification;
use PrismCms\Leads\Enums\LeadStatus;
use PrismCms\Leads\Filament\Resources\Leads\LeadResource;
use PrismCms\Leads\Filament\Resources\Leads\Pages\ManageLeads;
use PrismCms\Leads\Models\Lead;
use PrismCms\Leads\Tests\Fixtures\User;
use PrismCms\Leads\Tests\TestCase;

#[CoversClass(LeadResource::class)]
class LeadResourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::query()->create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'x']));
    }

    #[Test]
    public function it_hides_spam_by_default(): void
    {
        $enquiry = Lead::factory()->create(['classification' => LeadClassification::Valid]);
        $spam = Lead::factory()->create(['classification' => LeadClassification::Spam]);

        Livewire::test(ManageLeads::class)->assertCanSeeTableRecords([$enquiry])->assertCanNotSeeTableRecords([$spam]);
    }

    #[Test]
    public function the_owner_can_mark_a_lead_as_spam(): void
    {
        $lead = Lead::factory()->create(['classification' => LeadClassification::Valid]);

        Livewire::test(ManageLeads::class)->callTableAction('markSpam', $lead);

        $this->assertSame(LeadStatus::Spam, $lead->refresh()->status);
    }

    #[Test]
    public function it_opens_a_lead_from_its_email_link(): void
    {
        $lead = Lead::factory()->create();

        $page = Livewire::withQueryParams(['tableAction' => 'view', 'tableActionRecord' => $lead->id])
            ->test(ManageLeads::class)
            ->call('loadTable')
            ->call('mountDefaultActions');

        $this->assertSame(['view', $lead->id], [$page->get('mountedActions.0.name'), $page->get('mountedActions.0.context.recordKey')]);
    }
}
