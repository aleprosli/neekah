<?php

namespace App\Console\Commands;

use App\Enums\Lindung\AssignmentStatus;
use App\Jobs\SendTelegramAlert;
use App\Models\Lindung\Lead;
use App\Notifications\Lindung\LeadsWaiting;
use App\Support\Lindung\LindungRecipients;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

class WatchLindungLeads extends Command
{
    protected $signature = 'neekah:lindung-watch';

    protected $description = 'Warn Lindung managers about leads left unassigned, or assigned but not accepted, for too long';

    /** Hours a new lead may wait for a consultant. */
    public const UNASSIGNED_HOURS = 4;

    /** Hours a consultant may leave a lead unaccepted. */
    public const UNACCEPTED_HOURS = 24;

    /**
     * Runs hourly. Each lead is raised once per kind of delay, so a lead
     * nobody picks up does not raise a fresh alarm every hour.
     */
    public function handle(): int
    {
        $unassigned = $this->firstWarnings('unassigned', Lead::open()
            ->whereNull('assigned_consultant_id')
            ->where('submitted_at', '<', now()->subHours(self::UNASSIGNED_HOURS))
            ->get());

        $unaccepted = $this->firstWarnings('unaccepted', Lead::open()
            ->whereHas('currentAssignment', fn ($query) => $query
                ->where('assignment_status', AssignmentStatus::Pending)
                ->where('assigned_at', '<', now()->subHours(self::UNACCEPTED_HOURS)))
            ->get());

        if ($unassigned->isEmpty() && $unaccepted->isEmpty()) {
            $this->components->info('Nothing waiting too long.');

            return self::SUCCESS;
        }

        Notification::send(LindungRecipients::managers(), new LeadsWaiting(
            $unassigned->pluck('lead_reference')->all(),
            $unaccepted->pluck('lead_reference')->all(),
        ));

        SendTelegramAlert::about('⏰ <b>Neekah Lindung: leads waiting</b>', [
            'Unassigned over '.self::UNASSIGNED_HOURS.'h' => $unassigned->count(),
            'Not accepted over '.self::UNACCEPTED_HOURS.'h' => $unaccepted->count(),
            'Open' => route('lindung.panel.leads.index'),
        ]);

        $this->components->info("{$unassigned->count()} unassigned, {$unaccepted->count()} unaccepted lead(s) raised.");

        return self::SUCCESS;
    }

    /**
     * The leads not yet raised for this kind of delay, marking them raised.
     *
     * @param  Collection<int, Lead>  $leads
     * @return Collection<int, Lead>
     */
    private function firstWarnings(string $kind, Collection $leads): Collection
    {
        return $leads->filter(fn (Lead $lead): bool => Cache::add("lindung:watch:{$kind}:{$lead->id}", true, now()->addDays(14)))->values();
    }
}
