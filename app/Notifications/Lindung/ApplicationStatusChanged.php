<?php

namespace App\Notifications\Lindung;

use App\Models\Lindung\Application;
use App\Models\User;
use App\Support\NeekahMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the customer where their application stands. Only the reference and
 * the status travel; notes stay inside the panel.
 */
class ApplicationStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Application $application) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User ? ['mail', 'database'] : ['mail'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'icon' => '🛡️',
            'title_key' => 'lindung.notifications.application_status.title',
            'title_params' => ['reference' => $this->application->application_reference],
            'body_key' => 'lindung.notifications.application_status.body',
            'body_params' => ['status' => $this->application->status->label()],
            'url' => route('lindung.account.index'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = NeekahMail::to($notifiable instanceof User ? $notifiable : $this->application->customer->full_name)
            ->subject(__('lindung.notifications.application_status.subject', ['reference' => $this->application->application_reference]))
            ->line(__('lindung.notifications.application_status.intro', [
                'reference' => $this->application->application_reference,
                'status' => $this->application->status->label(),
            ]))
            ->line(__('lindung.notifications.application_status.contact'));

        return $notifiable instanceof User
            ? $mail->action(__('lindung.notifications.application_status.action'), route('lindung.account.index'))
            : $mail;
    }
}
