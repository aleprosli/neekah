<?php

namespace App\Notifications\Lindung;

use App\Models\Lindung\Lead;
use App\Support\NeekahMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A consultation request arrived. Only the reference and the category travel
 * in the message; who it is from is read in the panel, behind its log.
 */
class LeadReceived extends Notification implements ShouldQueue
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
            'title_key' => 'lindung.notifications.lead_received.title',
            'title_params' => ['reference' => $this->lead->lead_reference],
            'body_key' => 'lindung.notifications.lead_received.body',
            'body_params' => ['category' => $this->lead->category->name],
            'url' => route('lindung.panel.leads.show', $this->lead),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return NeekahMail::to($notifiable)
            ->subject(__('lindung.notifications.lead_received.subject', ['reference' => $this->lead->lead_reference]))
            ->line(__('lindung.notifications.lead_received.intro', [
                'reference' => $this->lead->lead_reference,
                'category' => $this->lead->category->name,
            ]))
            ->action(__('lindung.notifications.lead_received.action'), route('lindung.panel.leads.show', $this->lead));
    }
}
