<?php

namespace App\Notifications\Lindung;

use App\Models\Lindung\Lead;
use App\Support\NeekahMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A lead was given to this consultant. Like LeadReceived, only the reference
 * and category travel: the customer is read in the panel, behind its log.
 */
class LeadAssigned extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Lead $lead) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'icon' => '🛡️',
            'title_key' => 'lindung.notifications.lead_assigned.title',
            'title_params' => ['reference' => $this->lead->lead_reference],
            'body_key' => 'lindung.notifications.lead_assigned.body',
            'body_params' => ['category' => $this->lead->category->name],
            'url' => route('lindung.panel.leads.show', $this->lead),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return NeekahMail::to($notifiable)
            ->subject(__('lindung.notifications.lead_assigned.subject', ['reference' => $this->lead->lead_reference]))
            ->line(__('lindung.notifications.lead_assigned.intro', [
                'reference' => $this->lead->lead_reference,
                'category' => $this->lead->category->name,
            ]))
            ->action(__('lindung.notifications.lead_assigned.action'), route('lindung.panel.leads.show', $this->lead));
    }
}
