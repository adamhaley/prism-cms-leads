<?php

declare(strict_types=1);

namespace PrismCms\Leads\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use PrismCms\Leads\Filament\Resources\Leads\LeadResource;
use PrismCms\Leads\Models\Lead;
use Throwable;

/**
 * Emails a new lead to the owner, with the reply going straight to the sender.
 */
class LeadReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Lead $lead) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $lead = $this->lead;
        $notGiven = __('prism-leads::leads.mail.not_given');

        $mail = (new MailMessage)
            ->subject(__('prism-leads::leads.mail.subject', ['name' => $lead->name ?? $lead->email ?? $lead->phone]))
            ->line(__('prism-leads::leads.fields.name').': '.($lead->name ?? $notGiven))
            ->line(__('prism-leads::leads.fields.email').': '.($lead->email ?? $notGiven))
            ->line(__('prism-leads::leads.fields.phone').': '.($lead->phone ?? $notGiven))
            ->line(__('prism-leads::leads.fields.message').':')
            ->line($lead->message ?? $notGiven);

        if ($lead->classification !== null) {
            $mail->line(__('prism-leads::leads.mail.classified', [
                'classification' => $lead->classification->getLabel(),
                'confidence' => $lead->classification_confidence,
                'reason' => $lead->classification_reason,
            ]));
        }

        if ($lead->email !== null) {
            $mail->replyTo($lead->email, $lead->name);
        }

        $url = $this->adminUrl();

        return $url === null ? $mail : $mail->action(__('prism-leads::leads.mail.open'), $url);
    }

    /** The lead in the admin, when a panel has the leads plugin. */
    private function adminUrl(): ?string
    {
        try {
            return LeadResource::getUrl('index', ['tableAction' => 'view', 'tableActionRecord' => $this->lead->id]);
        } catch (Throwable) {
            return null;
        }
    }
}
