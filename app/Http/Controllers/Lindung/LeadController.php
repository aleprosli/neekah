<?php

namespace App\Http\Controllers\Lindung;

use App\Actions\Lindung\SubmitLead;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lindung\SubmitLeadRequest;
use App\Support\Lindung\LeadAttribution;
use Illuminate\Http\RedirectResponse;

class LeadController extends Controller
{
    public function store(SubmitLeadRequest $request, SubmitLead $submitLead): RedirectResponse
    {
        $lead = $submitLead->handle(
            $request->category(),
            $request->lead(),
            LeadAttribution::pull($request),
            $request->user(),
        );

        return redirect()
            ->route('lindung.received')
            ->with('lindung.reference', $lead->lead_reference);
    }
}
