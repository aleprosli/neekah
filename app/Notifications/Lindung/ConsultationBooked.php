<?php

namespace App\Notifications\Lindung;

use App\Models\Lindung\Consultation;
use App\Models\User;
use App\Support\NeekahMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the customer when their consultation is, how it will happen and who
 * will be there.
 */
class ConsultationBooked extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Consultation $consultation) {}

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
            'icon' => '📅',
            'title_key' => 'lindung.notifications.consultation_booked.title',
            'title_params' => [],
            'body_key' => 'lindung.notifications.consultation_booked.body',
            'body_params' => $this->details(),
            'url' => route('lindung.account.index'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = NeekahMail::to($notifiable instanceof User ? $notifiable : $this->consultation->lead->customer->full_name)
            ->subject(__('lindung.notifications.consultation_booked.subject'))
            ->line(__('lindung.notifications.consultation_booked.body', $this->details()));

        if ($this->consultation->meeting_link) {
            $mail->action(__('lindung.notifications.consultation_booked.join'), $this->consultation->meeting_link);
        } elseif ($notifiable instanceof User) {
            $mail->action(__('lindung.notifications.application_status.action'), route('lindung.account.index'));
        }

        return $mail;
    }

    /**
     * @return array{when: string, type: string, consultant: string}
     */
    private function details(): array
    {
        return [
            'when' => $this->consultation->scheduled_at->translatedFormat('l, j F Y, g:i A'),
            'type' => $this->consultation->consultation_type->label(),
            'consultant' => $this->consultation->consultant->full_name,
        ];
    }
}
