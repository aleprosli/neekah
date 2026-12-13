<x-lindung.page :title="__('lindung.seo.index.title')">
    <x-lindung.form-hero :title="__('lindung.hero.title')" :lead="__('lindung.hero.lead')" :form="$form" :agency="$agency" />

    <x-site.feature-section id="cara" tone="raised" :eyebrow="__('lindung.how.eyebrow')" :title="__('lindung.how.title')">
        <ol class="mx-auto grid max-w-5xl gap-6 sm:grid-cols-3">
            @foreach (['ask', 'contact', 'decide'] as $step)
                <li class="flex min-w-0 flex-col gap-3 rounded-3xl border border-line bg-ivory p-6">
                    <span class="flex size-9 items-center justify-center rounded-full bg-brand-600 font-display text-sm font-semibold text-white">{{ $loop->iteration }}</span>
                    <span class="font-semibold">{{ __('lindung.how.'.$step.'.title') }}</span>
                    <span class="text-sm text-ink-muted">{{ __('lindung.how.'.$step.'.body') }}</span>
                </li>
            @endforeach
        </ol>
    </x-site.feature-section>

    <x-site.feature-section id="kategori" :eyebrow="__('lindung.categories.eyebrow')" :title="__('lindung.categories.title')" :body="__('lindung.categories.body')">
        <x-lindung.category-grid :categories="$categories" />
    </x-site.feature-section>

    <x-site.feature-section id="kenapa" tone="deep" :eyebrow="__('lindung.why.eyebrow')" :title="__('lindung.why.title')">
        <div class="mx-auto grid max-w-5xl gap-6 sm:grid-cols-3">
            @foreach (['income', 'medical', 'legacy'] as $reason)
                <div class="min-w-0 rounded-3xl border border-line bg-surface-raised p-6">
                    <h3 class="font-display text-lg font-semibold">{{ __('lindung.why.'.$reason.'.title') }}</h3>
                    <p class="mt-2 text-sm text-ink-muted">{{ __('lindung.why.'.$reason.'.body') }}</p>
                </div>
            @endforeach
        </div>
    </x-site.feature-section>

    <x-site.feature-section id="kepercayaan" :eyebrow="__('lindung.trust.eyebrow')" :title="__('lindung.trust.title')">
        <div class="mx-auto grid max-w-5xl gap-6 sm:grid-cols-3">
            @foreach (['appointed' => 'shield', 'privacy' => 'lock', 'choice' => 'check'] as $point => $icon)
                <div class="flex min-w-0 flex-col gap-3 rounded-3xl border border-line bg-surface-raised p-6">
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-nav-icon :name="$icon" class="size-5" /></span>
                    <h3 class="font-display text-lg font-semibold">{{ __('lindung.trust.'.$point.'.title') }}</h3>
                    <p class="text-sm text-ink-muted">{{ __('lindung.trust.'.$point.'.body') }}</p>
                </div>
            @endforeach
        </div>
    </x-site.feature-section>

    <x-lindung.faq :faqs="$faqs" />

    <x-site.feature-cta :title="__('lindung.closing.title')" :body="__('lindung.closing.body')">
        <x-site.button href="#konsultasi">{{ __('lindung.hero.cta') }}</x-site.button>
    </x-site.feature-cta>
</x-lindung.page>
