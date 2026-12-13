<?php

namespace App\Actions\Lindung;

use App\Enums\Lindung\ApplicationStatus;
use App\Enums\Lindung\LeadActivityType;
use App\Models\Lindung\Application;
use App\Models\Lindung\Lead;
use App\Models\Lindung\Product;
use App\Models\User;
use App\Notifications\Lindung\ApplicationStatusChanged;
use Illuminate\Support\Facades\DB;

/**
 * Open an application on a lead and move it along. Every move is logged with
 * whether it was confirmed with the operator, carried onto the lead's status
 * and timeline, and told to the customer once it is more than a draft.
 */
class ManageApplication
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function open(User $by, Lead $lead, ?Product $product, ?string $planName): Application
    {
        return DB::transaction(function () use ($by, $lead, $product, $planName): Application {
            $application = $lead->applications()->create([
                'application_reference' => Application::newReference(),
                'customer_id' => $lead->customer_id,
                'consultant_id' => $lead->assigned_consultant_id,
                'product_id' => $product?->id,
                'plan_name' => $product ? null : $planName,
                'status' => ApplicationStatus::InProgress,
            ]);

            $application->statusLogs()->create([
                'to_status' => ApplicationStatus::InProgress,
                'changed_by' => $by->id,
                'changed_at' => now(),
            ]);

            $lead->advanceTo(ApplicationStatus::InProgress->leadStatus());
            $lead->recordActivity(LeadActivityType::ApplicationOpened, $by, $application->application_reference.' · '.$application->planLabel());
            $this->audit->handle($by, 'application.opened', $application, new: ['reference' => $application->application_reference]);

            return $application;
        });
    }

    public function changeStatus(User $by, Application $application, ApplicationStatus $status, ?string $operatorReference, ?string $note): void
    {
        $from = $application->status;

        DB::transaction(function () use ($by, $application, $status, $operatorReference, $note, $from): void {
            $application->update([
                'status' => $status,
                'operator_reference' => $operatorReference ?: $application->operator_reference,
                'submitted_at' => $application->submitted_at ?? ($status === ApplicationStatus::Submitted ? now() : null),
                'issued_at' => $status === ApplicationStatus::Issued ? now() : $application->issued_at,
            ]);

            $application->statusLogs()->create([
                'from_status' => $from,
                'to_status' => $status,
                'operator_confirmed' => $status->needsOperatorConfirmation(),
                'note' => $note,
                'changed_by' => $by->id,
                'changed_at' => now(),
            ]);

            $lead = $application->lead;

            if ($status === ApplicationStatus::Issued) {
                $lead->update(['status' => $status->leadStatus()]);
            } elseif ($status->leadStatus()) {
                $lead->advanceTo($status->leadStatus());
            }

            $lead->recordActivity(LeadActivityType::ApplicationStatusChanged, $by,
                $application->application_reference.' · '.__('lindung.panel.work.status_moved', ['from' => $from->label(), 'to' => $status->label()]));

            $this->audit->handle($by, 'application.status_changed', $application, ['status' => $from->value], ['status' => $status->value]);
        });

        if ($status->isVisibleToCustomer() && ($customer = $application->customer->contactable())) {
            $customer->notify(new ApplicationStatusChanged($application));
        }
    }
}
