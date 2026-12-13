<?php

namespace App\Http\Controllers\Lindung;

use App\Enums\Lindung\BudgetRange;
use App\Enums\Lindung\ConsentType;
use App\Enums\Lindung\ContactTime;
use App\Enums\Lindung\MaritalStatus;
use App\Enums\Lindung\MonthlyIncome;
use App\Enums\Lindung\SmokerStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lindung\SubmitLeadRequest;
use App\Models\Lindung\Category;
use App\Support\Lindung\LeadAttribution;
use App\Support\Lindung\LindungSettings;
use App\Support\Seo;
use App\Support\States;
use App\Support\TurnstileSettings;
use App\Support\VueProps;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Neekah Lindung's public pages: the landing page, one page per protection
 * category, the privacy notice and the thank-you page. Education and a way to
 * ask for a consultation; no prices, quotes, rankings or recommendations.
 */
class HomeController extends Controller
{
    /** The questions answered on the landing page, in order. */
    private const FAQS = ['what', 'cost', 'who', 'data', 'obligation'];

    public function __construct(
        private readonly LindungSettings $settings,
        private readonly TurnstileSettings $turnstile,
    ) {}

    public function index(Request $request, Seo $seo): View
    {
        LeadAttribution::capture($request);

        $this->describe($seo, __('lindung.seo.index.title'), __('lindung.seo.index.description'), []);

        $categories = Category::active()->ordered()->get();

        return view('lindung.index', [
            'categories' => $categories,
            'faqs' => self::faqs(),
            'agency' => $this->agency(),
            'form' => $this->formProps($categories, null),
        ]);
    }

    public function category(Request $request, Seo $seo, Category $category): View
    {
        abort_unless($category->is_active, 404);

        LeadAttribution::capture($request);

        $this->describe($seo, $category->name.' · '.__('lindung.name'), (string) $category->summary, [
            $category->name => route('lindung.categories.show', $category),
        ]);

        $categories = Category::active()->ordered()->get();

        return view('lindung.category', [
            'category' => $category,
            'products' => $category->products()->published()->orderBy('name')->get(),
            'others' => $categories->reject(fn (Category $other): bool => $other->is($category))->values(),
            'faqs' => self::faqs(),
            'agency' => $this->agency(),
            'form' => $this->formProps($categories, $category),
        ]);
    }

    public function privacy(Seo $seo): View
    {
        $this->describe($seo, __('lindung.privacy.title'), __('lindung.privacy.lead'), [
            __('lindung.privacy.title') => route('lindung.privacy'),
        ]);

        return view('lindung.privacy', [
            'version' => $this->settings->noticeVersion(),
            'agency' => $this->agency(),
        ]);
    }

    /**
     * Shown once, straight after a request is sent: the reference lives in the
     * session, so this address shows nothing to anyone who opens it later.
     */
    public function received(Request $request, Seo $seo): View|RedirectResponse
    {
        $reference = $request->session()->get('lindung.reference');

        if (! $reference) {
            return redirect()->route('lindung.index');
        }

        $seo->title(__('lindung.received.title'))->noindex();

        return view('lindung.received', ['reference' => $reference]);
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    private static function faqs(): array
    {
        return array_map(fn (string $key): array => [
            'question' => __('lindung.faq.'.$key.'.question'),
            'answer' => __('lindung.faq.'.$key.'.answer'),
        ], self::FAQS);
    }

    /**
     * @return array{name: string, registration: string}|null
     */
    private function agency(): ?array
    {
        return $this->settings->agencyName() === '' ? null : [
            'name' => $this->settings->agencyName(),
            'registration' => $this->settings->agencyRegistration(),
        ];
    }

    /**
     * @param  iterable<Category>  $categories
     * @return array<string, mixed>
     */
    private function formProps(iterable $categories, ?Category $selected): array
    {
        $options = fn (array $cases): array => array_map(fn ($case): array => ['value' => $case->value, 'label' => $case->label()], $cases);

        return VueProps::for([
            'action' => route('lindung.leads.store'),
            'privacyUrl' => route('lindung.privacy'),
            'turnstileSiteKey' => $this->turnstile->isEnabled() ? $this->turnstile->siteKey() : null,
            'categories' => collect($categories)->map(fn (Category $category): array => [
                'value' => $category->slug,
                'label' => $category->name,
                'icon' => $category->icon ?: 'shield',
            ])->values()->all(),
            'smokerStatuses' => $options(SmokerStatus::cases()),
            'states' => array_map(fn (array $state): array => ['value' => $state['value'], 'label' => $state['label']], States::options()),
            'incomes' => $options(MonthlyIncome::cases()),
            'ageRange' => ['min' => SubmitLeadRequest::MIN_AGE, 'max' => SubmitLeadRequest::MAX_AGE],
            'maritalStatuses' => $options(MaritalStatus::cases()),
            'budgetRanges' => $options(BudgetRange::cases()),
            'contactTimes' => $options(ContactTime::cases()),
            'consents' => array_map(fn (ConsentType $type): array => [
                'name' => $type->field(),
                'text' => $type->text(),
                'required' => $type->isRequired(),
            ], ConsentType::cases()),
            'old' => [
                ...session()->getOldInput(),
                'category' => old('category', $selected?->slug),
                'full_name' => old('full_name', auth()->user()?->name),
                'phone' => old('phone', auth()->user()?->phone),
                'email' => old('email', auth()->user()?->email),
            ],
        ]);
    }

    /**
     * @param  array<string, string>  $trail
     */
    private function describe(Seo $seo, string $title, string $description, array $trail): void
    {
        $seo->title($title)
            ->description($description)
            ->breadcrumbs([
                'Neekah' => route('vendors.index'),
                __('lindung.name') => route('lindung.index'),
                ...$trail,
            ]);

        // Until the panel opens Lindung to the public, only staff see these
        // pages, and nothing about them should reach a search engine.
        if (! $this->settings->isEnabled()) {
            $seo->noindex();
        }
    }
}
