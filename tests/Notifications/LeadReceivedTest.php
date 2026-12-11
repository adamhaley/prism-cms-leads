<?php

declare(strict_types=1);

namespace PrismCms\Leads\Tests\Notifications;

use Illuminate\Notifications\AnonymousNotifiable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Leads\Models\Lead;
use PrismCms\Leads\Notifications\LeadReceived;
use PrismCms\Leads\Tests\TestCase;

#[CoversClass(LeadReceived::class)]
class LeadReceivedTest extends TestCase
{
    #[Test]
    public function a_reply_goes_to_the_sender(): void
    {
        $lead = Lead::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.com']);

        $mail = (new LeadReceived($lead))->toMail(new AnonymousNotifiable);

        $this->assertSame([['ada@example.com', 'Ada Lovelace']], $mail->replyTo);
    }

    #[Test]
    public function it_includes_the_message(): void
    {
        $lead = Lead::factory()->create(['message' => 'Could you review our retort process?']);

        $mail = (new LeadReceived($lead))->toMail(new AnonymousNotifiable);

        $this->assertContains('Could you review our retort process?', $mail->introLines);
    }
}
