<?php

namespace App\Notifications\Lindung;

use App\Models\Lindung\Lead;
use App\Support\NeekahMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A consultant asked for a lead to go to someone else. The reason is on the
 * lead's timeline, not in the message.
 */
class ReassignmentRequested extends Notification implements ShouldQueue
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
            'icon' => '🔁',
            'title_key' => 'lindung.notifications.reassignment_requested.title',
            'title_params' => ['reference' => $this->lead->lead_reference],
            'body_key' => 'lindung.notifications.reassignment_requested.body',
            'body_params' => [],
            'url' => route('lindung.panel.leads.show', $this->lead),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return NeekahMail::to($notifiable)
            ->subject(__('lindung.notifications.reassignment_requested.subject', ['reference' => $this->lead->lead_reference]))
            ->line(__('lindung.notifications.reassignment_requested.intro', ['reference' => $this->lead->lead_reference]))
            ->action(__('lindung.notifications.lead_received.action'), route('lindung.panel.leads.show', $this->lead));
    }
}
