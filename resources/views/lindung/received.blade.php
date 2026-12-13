<x-lindung.page :title="__('lindung.received.title')">
    <x-lindung.hero :title="__('lindung.received.title')" :lead="__('lindung.received.lead')">
        <x-site.button :href="route('lindung.index')" variant="secondary">{{ __('lindung.received.back') }}</x-site.button>
    </x-lindung.hero>

    <x-site.feature-section tone="raised">
        <div class="mx-auto flex max-w-xl flex-col items-center gap-3 text-center">
            <p class="text-sm text-ink-muted">{{ __('lindung.received.reference_label') }}</p>
            <p class="rounded-2xl border border-gold-300 bg-ivory px-6 py-3 font-mono text-2xl font-semibold tracking-widest">{{ $reference }}</p>
            <p class="text-sm text-ink-muted">{{ __('lindung.received.keep') }}</p>
        </div>
    </x-site.feature-section>
</x-lindung.page>
