<?php

namespace App\Support\Lindung;

use App\Models\Lindung\Lead;
use Illuminate\Validation\Validator;

/**
 * Consultations and follow-ups belong to the lead's consultant, so a lead
 * must be open and with someone before either can be added to it.
 */
class LeadMustBeWorkable
{
    public static function check(Validator $validator, Lead $lead, string $field): void
    {
        if (! $lead->status->isOpen()) {
            $validator->errors()->add($field, __('lindung.panel.work.lead_closed'));
        } elseif ($lead->assigned_consultant_id === null) {
            $validator->errors()->add($field, __('lindung.panel.work.lead_unassigned'));
        }
    }
}
