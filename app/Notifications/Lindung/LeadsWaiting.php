<?php

namespace App\Notifications\Lindung;

use App\Console\Commands\WatchLindungLeads;
use App\Support\NeekahMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Leads that have waited too long for a consultant, or for their consultant
 * to accept them. References only.
 */
class LeadsWaiting extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $unassigned
     * @param  list<string>  $unaccepted
     */
    public function __construct(public array $unassigned, public array $unaccepted) {}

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
            'icon' => '⏰',
            'title_key' => 'lindung.notifications.leads_waiting.title',
            'title_params' => [],
            'body_key' => 'lindung.notifications.leads_waiting.body',
            'body_params' => $this->counts(),
            'url' => route('lindung.panel.leads.index'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = NeekahMail::to($notifiable)
            ->subject(__('lindung.notifications.leads_waiting.subject'))
            ->line(__('lindung.notifications.leads_waiting.body', $this->counts()));

        if ($this->unassigned !== []) {
            $mail->line(__('lindung.notifications.leads_waiting.unassigned_list', ['references' => implode(', ', $this->unassigned)]));
        }

        if ($this->unaccepted !== []) {
            $mail->line(__('lindung.notifications.leads_waiting.unaccepted_list', ['references' => implode(', ', $this->unaccepted)]));
        }

        return $mail->action(__('lindung.notifications.lead_received.action'), route('lindung.panel.leads.index'));
    }

    /**
     * @return array{unassigned: int, unaccepted: int, unassigned_hours: int, unaccepted_hours: int}
     */
    private function counts(): array
    {
        return [
            'unassigned' => count($this->unassigned),
            'unaccepted' => count($this->unaccepted),
            'unassigned_hours' => WatchLindungLeads::UNASSIGNED_HOURS,
            'unaccepted_hours' => WatchLindungLeads::UNACCEPTED_HOURS,
        ];
    }
}
