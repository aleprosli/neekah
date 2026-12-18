<?php

namespace App\Console\Commands;

use App\Enums\Lindung\AppointmentStatus;
use App\Enums\Lindung\ConsultationStatus;
use App\Models\Lindung\Consultant;
use App\Notifications\Lindung\DailyAgenda;
use Illuminate\Console\Command;

class SendLindungAgenda extends Command
{
    protected $signature = 'neekah:lindung-agenda';

    protected $description = 'Tell each active Lindung consultant what is on today: consultations, follow-ups due and overdue';

    /**
     * Runs once each morning. A consultant with nothing on today and nothing
     * late gets no message.
     */
    public function handle(): int
    {
        $sent = 0;

        Consultant::query()
            ->where('appointment_status', AppointmentStatus::Active)
            ->with('user')
            ->withCount([
                'consultations as today' => fn ($query) => $query->where('status', ConsultationStatus::Scheduled)->whereDate('scheduled_at', today()),
                'followUps as due_today' => fn ($query) => $query->pending()->whereBetween('due_at', [now(), today()->endOfDay()]),
                'followUps as overdue' => fn ($query) => $query->pending()->where('due_at', '<', now()),
            ])
            ->each(function (Consultant $consultant) use (&$sent): void {
                if ($consultant->today + $consultant->due_today + $consultant->overdue === 0 || $consultant->user->deactivated_at) {
                    return;
                }

                $consultant->user->notify(new DailyAgenda($consultant->today, $consultant->due_today, $consultant->overdue));
                $sent++;
            });

        $this->components->info("{$sent} Lindung agenda(s) sent.");

        return self::SUCCESS;
    }
}
