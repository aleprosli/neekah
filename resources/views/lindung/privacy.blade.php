<x-lindung.page :title="__('lindung.privacy.title')">
    <x-lindung.hero :title="__('lindung.privacy.title')" :lead="__('lindung.privacy.lead')" :crumb="__('lindung.privacy.title')" />

    <x-site.feature-section tone="raised">
        <div class="mx-auto flex max-w-3xl flex-col gap-6 text-sm">
            <p class="text-xs text-ink-muted">{{ __('lindung.privacy.version', ['version' => $version]) }}</p>
            @foreach (['collect', 'purpose', 'sharing', 'retention', 'rights', 'marketing'] as $section)
                <div>
                    <h2 class="font-display text-xl font-semibold">{{ __('lindung.privacy.sections.'.$section.'.title') }}</h2>
                    <p class="mt-2 text-ink-muted">{{ __('lindung.privacy.sections.'.$section.'.body') }}</p>
                </div>
            @endforeach
            @if ($agency)
                <p class="text-ink-muted">{{ __('lindung.privacy.agency', ['agency' => $agency['name']]) }}</p>
            @endif
        </div>
    </x-site.feature-section>
</x-lindung.page>
