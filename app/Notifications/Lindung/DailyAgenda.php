<?php

namespace App\Notifications\Lindung;

use App\Support\NeekahMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A consultant's morning count: consultations today, follow-ups due today and
 * follow-ups already late. Counts only; the details are in the panel.
 */
class DailyAgenda extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $consultations, public int $dueToday, public int $overdue) {}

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
            'icon' => '📋',
            'title_key' => 'lindung.notifications.daily_agenda.title',
            'title_params' => [],
            'body_key' => 'lindung.notifications.daily_agenda.body',
            'body_params' => $this->counts(),
            'url' => route('lindung.panel.dashboard'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return NeekahMail::to($notifiable)
            ->subject(__('lindung.notifications.daily_agenda.subject'))
            ->line(__('lindung.notifications.daily_agenda.body', $this->counts()))
            ->action(__('lindung.notifications.daily_agenda.action'), route('lindung.panel.dashboard'));
    }

    /**
     * @return array{consultations: int, due: int, overdue: int}
     */
    private function counts(): array
    {
        return ['consultations' => $this->consultations, 'due' => $this->dueToday, 'overdue' => $this->overdue];
    }
}
