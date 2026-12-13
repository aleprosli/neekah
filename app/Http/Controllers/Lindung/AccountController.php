<?php

namespace App\Http\Controllers\Lindung;

use App\Enums\Lindung\ApplicationStatus;
use App\Enums\Lindung\ConsentType;
use App\Enums\Lindung\ConsultationStatus;
use App\Http\Controllers\Controller;
use App\Models\Lindung\Consent;
use App\Models\Lindung\Customer;
use App\Models\Lindung\Lead;
use App\Support\Lindung\LindungSettings;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * A signed-in customer's own Lindung requests: where each stands, booked
 * consultations and applications past the draft. They see statuses and dates,
 * never the consultant's notes. Requests sent as a guest are not linked to an
 * account, so they do not appear here.
 */
class AccountController extends Controller
{
    public function index(Request $request, Seo $seo): View
    {
        $seo->title(__('lindung.account.title'))->noindex();

        $customers = $request->user()->lindungCustomers()->pluck('id');

        $leads = Lead::query()
            ->whereIn('customer_id', $customers)
            ->with([
                'category', 'assignedConsultant',
                'consultations' => fn ($query) => $query->where('status', '!=', ConsultationStatus::Cancelled)->orderBy('scheduled_at'),
                'applications' => fn ($query) => $query->where('status', '!=', ApplicationStatus::Draft)->with(['product', 'statusLogs' => fn ($logs) => $logs->orderBy('changed_at')]),
            ])
            ->latest('submitted_at')
            ->get();

        return view('lindung.account.index', [
            'leads' => $leads,
            'marketing' => $this->marketingConsent($customers->all()),
        ]);
    }

    /**
     * Turn marketing messages on or off. Recorded as a new consent decision,
     * so the history of what the customer agreed to, and when, stays whole.
     */
    public function marketing(Request $request, LindungSettings $settings): RedirectResponse
    {
        $accepted = $request->validate(['marketing' => ['required', 'boolean']])['marketing'];

        $request->user()->lindungCustomers()->each(fn (Customer $customer) => Consent::create([
            'customer_id' => $customer->id,
            'consent_type' => ConsentType::Marketing,
            'consent_version' => $settings->noticeVersion(),
            'consent_text_hash' => Consent::hashText(ConsentType::Marketing->text()),
            'locale' => app()->getLocale(),
            'accepted' => (bool) $accepted,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'accepted_at' => now(),
        ]));

        return back()->with('status', __($accepted ? 'lindung.account.marketing_on' : 'lindung.account.marketing_off'));
    }

    /**
     * @param  list<int>  $customers
     */
    private function marketingConsent(array $customers): bool
    {
        return (bool) Consent::query()
            ->whereIn('customer_id', $customers)
            ->where('consent_type', ConsentType::Marketing)
            ->latest('accepted_at')->latest('id')
            ->value('accepted');
    }
}
