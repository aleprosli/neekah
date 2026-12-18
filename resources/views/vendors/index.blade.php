<x-layouts.app :title="$activeCategory?->name ?? 'Cari Vendor'">
    <x-site.header />
    <x-vendor-search filter-dialog="filters" :categories="$categories" :states="$states" :state-options="$stateOptions">
        {{-- Neekah Lindung (with Putera Empire) as a thin strip above the hero,
             first page only, so it never sits between the vendors. --}}
        <x-slot:top>
            @if ($vendors->onFirstPage())
                <x-lindung.promo-strip />
            @endif
        </x-slot:top>
    </x-vendor-search>

    <main class="relative bg-ivory">
        <x-site.florals corners="none" sprig cluster />

        <div class="relative mx-auto max-w-[1760px] px-4 pb-24 sm:px-6 md:pb-10 lg:px-10">
        {{-- Category tiles --}}
        {{-- Centred while the tiles fit; once there are more than the width holds
             they start at the left and scroll, with arrows on a desktop, which
             has no swipe. justify-center would cut both ends off instead. --}}
        <div class="border-b border-line py-5">
            <div data-scroller class="group/scroller relative">
                <button type="button" data-scroll-prev hidden class="absolute top-1/2 left-0 z-10 hidden size-9 -translate-y-[calc(50%+0.75rem)] items-center justify-center rounded-full border border-line bg-surface-raised text-ink shadow-md transition hover:border-brand-400 md:flex" aria-label="Kategori sebelumnya">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <div data-scroll-track class="no-scrollbar -mx-4 flex scroll-smooth overflow-x-auto px-4 py-1 sm:mx-0 sm:px-0">
                <ul class="mx-auto flex w-max gap-4 sm:gap-6">
                    <li>
                        <a href="{{ route('vendors.index', array_filter(['q' => $filters['q'], 'state' => $filters['state']])) }}" @class(['group flex w-16 flex-col items-center gap-2 text-center text-[11px] font-medium whitespace-nowrap transition', 'text-brand-700' => ! $filters['category'], 'text-ink-muted hover:text-ink' => $filters['category']])>
                            <span @class(['flex size-14 items-center justify-center overflow-hidden rounded-full bg-white text-2xl transition', 'shadow-md shadow-brand-600/30 ring-2 ring-brand-600' => ! $filters['category'], 'ring-1 ring-line group-hover:ring-brand-300' => $filters['category']])>
                                <x-category-icon class="size-9" fallback="🎉" />
                            </span>
                            {{ __('marketplace.filters.all') }}
                        </a>
                    </li>
                    @foreach ($categories as $category)
                        <li>
                            <a href="{{ route('vendors.index', array_filter(['category' => $category->slug, 'q' => $filters['q'], 'state' => $filters['state']])) }}" @class(['group flex w-16 flex-col items-center gap-2 text-center text-[11px] font-medium whitespace-nowrap transition', 'text-brand-700' => $filters['category'] === $category->slug, 'text-ink-muted hover:text-ink' => $filters['category'] !== $category->slug])>
                                <span @class(['flex size-14 items-center justify-center overflow-hidden rounded-full bg-white text-2xl transition', 'shadow-md shadow-brand-600/30 ring-2 ring-brand-600' => $filters['category'] === $category->slug, 'ring-1 ring-line group-hover:ring-brand-300' => $filters['category'] !== $category->slug])>
                                    <x-category-icon class="size-9" :category="$category" />
                                </span>
                                {{ $category->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
                </div>
                <button type="button" data-scroll-next hidden class="absolute top-1/2 right-0 z-10 hidden size-9 -translate-y-[calc(50%+0.75rem)] items-center justify-center rounded-full border border-line bg-surface-raised text-ink shadow-md transition hover:border-brand-400 md:flex" aria-label="Kategori seterusnya">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
        </div>

        {{-- Filter toolbar --}}
        @php
            $priceLabel = match (true) {
                $filters['min_price'] !== null && $filters['max_price'] !== null => 'RM'.number_format($filters['min_price']).' – RM'.number_format($filters['max_price']),
                $filters['max_price'] !== null => __('marketplace.filters.under', ['amount' => 'RM'.number_format($filters['max_price'])]),
                $filters['min_price'] !== null => __('marketplace.filters.from', ['amount' => 'RM'.number_format($filters['min_price'])]),
                default => null,
            };
            $fieldClasses = 'w-full rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand-400 focus:outline-none';
            $chipOption = 'cursor-pointer rounded-full border border-line px-3 py-1.5 text-sm transition has-checked:border-brand-600 has-checked:bg-brand-600 has-checked:text-white hover:border-brand-400';
        @endphp
        <div class="flex flex-col gap-4 py-5 md:flex-row md:items-center md:justify-between">
            <div class="hidden flex-wrap items-center gap-2 md:flex">
                <x-filter-popover :label="__('marketplace.search.state')" :active="$filters['state']">
                    <form method="GET" action="{{ route('vendors.index') }}" class="flex flex-col gap-3">
                        <x-filter-hidden :filters="$filters" except="state" />
                        <div
                            data-vue="ui-flag-select"
                            data-props="@vueProps([
                                'name' => 'state',
                                'options' => $stateOptions,
                                'modelValue' => $filters['state'] ?? '',
                                'placeholder' => __('pages.dash.mana_mana_negeri'),
                                'submitOnChange' => true,
                            ])"
                        >
                            <select name="state" class="nk-select pr-9 {{ $fieldClasses }}" onchange="this.form.requestSubmit()">
                                <option value="">{{ __('pages.dash.mana_mana_negeri') }}</option>
                                @foreach ($states as $state)
                                    <option value="{{ $state }}" @selected($filters['state'] === $state)>{{ $state }}</option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                </x-filter-popover>

                <x-filter-popover :label="__('marketplace.filters.price')" :active="$priceLabel" width="w-80">
                    <form method="GET" action="{{ route('vendors.index') }}" class="flex flex-col gap-3">
                        <x-filter-hidden :filters="$filters" :except="['min_price', 'max_price']" />
                        <p class="text-xs text-ink-muted">{{ __('marketplace.filters.price_hint') }}</p>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex flex-col gap-1 rounded-xl border border-line px-3 py-2 focus-within:border-brand-400">
                                <span class="text-[11px] text-ink-muted">{{ __('marketplace.filters.minimum') }}</span>
                                <input type="number" name="min_price" min="0" step="50" value="{{ $filters['min_price'] }}" placeholder="0" class="bg-transparent text-sm focus:outline-none">
                            </label>
                            <label class="flex flex-col gap-1 rounded-xl border border-line px-3 py-2 focus-within:border-brand-400">
                                <span class="text-[11px] text-ink-muted">{{ __('marketplace.filters.maximum') }}</span>
                                <input type="number" name="max_price" min="0" step="50" value="{{ $filters['max_price'] }}" placeholder="{{ __('marketplace.filters.no_limit') }}" class="bg-transparent text-sm focus:outline-none">
                            </label>
                        </div>
                        <div class="flex items-center justify-between">
                            @if ($priceLabel)
                                <a href="{{ route('vendors.index', array_filter(array_merge($filters, ['min_price' => null, 'max_price' => null, 'sort' => $filters['sort'] === 'recommended' ? null : $filters['sort']]), fn ($value) => $value !== null)) }}" class="text-xs font-medium underline underline-offset-4">{{ __('marketplace.filters.remove') }}</a>
                            @else
                                <span></span>
                            @endif
                            <button type="submit" class="rounded-full bg-brand-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-700">{{ __('marketplace.filters.apply') }}</button>
                        </div>
                    </form>
                </x-filter-popover>

                <x-filter-popover :label="__('marketplace.filters.rating')" :active="$filters['min_rating'] !== null ? number_format($filters['min_rating'], 1).'+' : null" width="w-64">
                    <form method="GET" action="{{ route('vendors.index') }}" class="flex flex-wrap gap-2">
                        <x-filter-hidden :filters="$filters" except="min_rating" />
                        @foreach (['' => __('marketplace.filters.all'), '4' => '4.0+', '4.5' => '4.5+', '4.8' => '4.8+'] as $value => $label)
                            <label class="{{ $chipOption }}">
                                <input type="radio" name="min_rating" value="{{ $value }}" class="sr-only" onchange="this.form.requestSubmit()" @checked((string) $filters['min_rating'] === (string) $value)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </form>
                </x-filter-popover>

                <x-filter-popover :label="__('marketplace.filters.tier')" :active="$filters['tier'] ? \App\Enums\VendorTier::from($filters['tier'])->label() : null" width="w-80">
                    <form method="GET" action="{{ route('vendors.index') }}" class="flex flex-wrap gap-2">
                        <x-filter-hidden :filters="$filters" except="tier" />
                        <label class="{{ $chipOption }}">
                            <input type="radio" name="tier" value="" class="sr-only" onchange="this.form.requestSubmit()" @checked(! $filters['tier'])>
                            {{ __('marketplace.filters.all') }}
                        </label>
                        @foreach ($tiers as $tier)
                            <label class="{{ $chipOption }}">
                                <input type="radio" name="tier" value="{{ $tier->value }}" class="sr-only" onchange="this.form.requestSubmit()" @checked($filters['tier'] === $tier->value)>
                                @if ($tier === \App\Enums\VendorTier::Recommended)🏆 @endif{{ $tier->label() }}
                            </label>
                        @endforeach
                    </form>
                </x-filter-popover>

                <button type="button" data-dialog-open="filters" class="flex items-center gap-2 rounded-full border border-dashed border-line px-4 py-2 text-sm font-medium transition hover:border-brand-400 hover:text-brand-700">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
                    {{ __('marketplace.filters.all_filters') }}
                    @if ($activeFilterCount)
                        <span class="rounded-full bg-brand-600 px-1.5 text-xs font-semibold text-white">{{ $activeFilterCount }}</span>
                    @endif
                </button>

                @if ($activeFilterCount || $filters['q'] || $filters['category'])
                    <a href="{{ route('vendors.index') }}" class="px-2 text-sm font-medium underline underline-offset-4">{{ __('marketplace.filters.clear') }}</a>
                @endif
            </div>

            <div class="flex items-center justify-between gap-3 text-sm md:justify-end">
                <p class="text-ink-muted">
                    <span class="font-display text-lg font-semibold text-ink">{{ trans_choice('marketplace.count', $vendors->total(), ['count' => $vendors->total()]) }}</span>
                    @if ($activeCategory) · {{ $activeCategory->name }} @endif
                    @if ($filters['q']) · "{{ $filters['q'] }}" @endif
                    @unless (app()->isProduction())
                        <span class="ml-1 rounded-full bg-gold-300/50 px-2 py-0.5 text-[11px] font-medium text-brand-900">{{ __('marketplace.demo') }}</span>
                    @endunless
                </p>

                <x-filter-popover :label="__('marketplace.filters.sort').': '.$sorts[$filters['sort']]" align="right" width="w-60">
                    <form method="GET" action="{{ route('vendors.index') }}" class="flex flex-col gap-1">
                        <x-filter-hidden :filters="$filters" except="sort" />
                        @foreach ($sorts as $value => $label)
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2 text-sm transition has-checked:bg-brand-50 has-checked:font-semibold has-checked:text-brand-700 hover:bg-surface-muted">
                                <input type="radio" name="sort" value="{{ $value }}" class="accent-brand-600" onchange="this.form.requestSubmit()" @checked($filters['sort'] === $value)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </form>
                </x-filter-popover>
            </div>
        </div>

        @if ($vendors->isEmpty())
            {{-- Neekah is a network first: when the list has nobody, the team
                 can still pass the request on to vendors who are not listed. --}}
            <div class="flex flex-col items-center gap-3 py-24 text-center">
                <span class="text-4xl">🔍</span>
                <h1 class="text-lg font-semibold">{{ __('marketplace.empty.title') }}</h1>
                <p class="max-w-md text-sm text-ink-muted">
                    Cuba longgarkan penapis, atau beritahu kami apa yang anda cari: kategori, lokasi dan tarikh majlis.
                    Kami akan kongsikan kepada rangkaian vendor kami dan bantu hubungkan anda.
                </p>
                <div class="mt-2 flex flex-col gap-2 sm:flex-row">
                    @if ($helpUrl)
                        <a href="{{ $helpUrl }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
                            <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .1-3.3-.8-2.8-1.1-4.5-3.9-4.7-4.1-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.4.6-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.6 2 1.1 1 2 1.3 2.3 1.4.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.7-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3Z"/></svg>
                            {{ __('marketplace.empty.whatsapp') }}
                        </a>
                    @endif
                    <a href="{{ route('vendors.index') }}" class="inline-flex items-center justify-center rounded-full border border-line px-5 py-2.5 text-sm font-semibold transition hover:border-brand-400">{{ __('marketplace.empty.clear') }}</a>
                </div>
            </div>
        @else
            <h1 class="sr-only">{{ $activeCategory?->name ?? __('pages.dash.semua_vendor') }}</h1>

            {{-- Pilihan Elite: Pro vendors whose earned tier is Top or
                 Recommended, on the first page of the Disyorkan order. Earned
                 by performance, so it sits apart from the boosted "Dipromosi"
                 cards, which are bought. --}}
            @if ($elite->isNotEmpty())
                <section class="relative mb-10 overflow-hidden rounded-3xl border border-gold-300/70 bg-linear-to-br from-ink via-brand-900 to-ink p-5 text-surface sm:p-7" aria-labelledby="pilihan-elite">
                    <div class="pointer-events-none absolute -top-24 -right-16 size-72 rounded-full bg-gold-300/15 blur-3xl" aria-hidden="true"></div>
                    <div class="relative mb-5 flex flex-wrap items-end justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-[0.3em] text-gold-300 uppercase">✦ {{ __('marketplace.elite.eyebrow') }}</p>
                            <h2 id="pilihan-elite" class="mt-1 font-display text-2xl font-semibold">{{ __('marketplace.elite.title') }}</h2>
                            <p class="mt-1 max-w-xl text-sm text-surface/75">{{ __('marketplace.elite.body') }}</p>
                        </div>
                        <a href="{{ route('features.pro') }}#elite" class="shrink-0 text-sm font-medium text-gold-300 underline underline-offset-4">{{ __('marketplace.elite.what') }}</a>
                    </div>
                    <ul class="no-scrollbar relative -mx-5 flex gap-4 overflow-x-auto px-5 pb-1 sm:-mx-7 sm:px-7">
                        @foreach ($elite as $vendor)
                            <li class="w-44 shrink-0 sm:w-52"><x-vendor-card :vendor="$vendor" on-dark /></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <ul class="grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-6 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6">
                @foreach ($vendors as $vendor)
                    <li><x-vendor-card :vendor="$vendor" comparable :promoted="(bool) $vendor->boosted" /></li>
                @endforeach
            </ul>

            {{-- Neekah Lindung again at the end of the list, before the page
                 links: after the vendors, so it never gets in the way. --}}
            <x-lindung.promo-card class="mt-12" />

            {{ $vendors->onEachSide(1)->links() }}
        @endif
        </div>
    </main>

    {{-- Compare tray --}}
    <div data-compare-tray hidden class="fixed inset-x-0 bottom-16 z-30 px-4 md:bottom-4">
        <div class="mx-auto flex max-w-3xl items-center gap-3 rounded-2xl border border-line bg-surface-raised px-4 py-3 shadow-2xl shadow-brand-900/20">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white" data-compare-count>0</span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-medium">{{ __('marketplace.compare.heading') }}</p>
                <p class="truncate text-xs text-ink-muted" data-compare-names></p>
                <p class="text-xs font-medium text-brand-700" data-compare-limit hidden>{{ __('marketplace.compare.limit') }}</p>
            </div>
            <button type="button" data-compare-clear class="shrink-0 text-xs font-medium text-ink-muted hover:text-ink">{{ __('marketplace.compare.clear') }}</button>
            <a data-compare-link href="{{ route('vendors.compare') }}" class="shrink-0 rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">{{ __('marketplace.compare.open') }}</a>
        </div>
    </div>

    {{-- Filter dialog --}}
    <dialog id="filters" class="m-auto w-full max-w-lg rounded-3xl bg-surface-raised p-0 text-ink shadow-2xl backdrop:bg-black/40 max-sm:mt-auto max-sm:mb-0 max-sm:max-h-[92dvh] max-sm:rounded-b-none">
        <form method="GET" action="{{ route('vendors.index') }}" class="flex max-h-[92dvh] flex-col">
            @if ($filters['category'])
                <input type="hidden" name="category" value="{{ $filters['category'] }}">
            @endif

            <div class="grid grid-cols-[2.5rem_1fr_2.5rem] items-center border-b border-line px-4 py-4">
                <button type="button" data-dialog-close class="flex size-8 items-center justify-center rounded-full hover:bg-surface-muted" aria-label="Tutup">✕</button>
                <h2 class="text-center font-display text-lg font-semibold">{{ __('marketplace.search.filters') }}</h2>
            </div>

            <div class="flex flex-col gap-7 overflow-y-auto px-6 py-6">
                <div class="flex flex-col gap-2">
                    <label for="q" class="font-semibold">{{ __('marketplace.search.label') }}</label>
                    <input id="q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Nama vendor, pakej, bandar…" class="rounded-xl border border-line bg-surface px-4 py-3 text-sm focus:border-brand-400 focus:outline-none">
                </div>

                <div
                    class="flex flex-col gap-2"
                    data-vue="ui-flag-select"
                    data-props="@vueProps([
                        'name' => 'state',
                        'label' => 'Negeri',
                        'options' => $stateOptions,
                        'modelValue' => $filters['state'] ?? '',
                        'placeholder' => __('pages.dash.mana_mana_negeri'),
                    ])"
                >
                    <label for="state" class="font-semibold">{{ __('marketplace.search.state') }}</label>
                    <select id="state" name="state" class="nk-select rounded-xl border border-line bg-surface px-4 py-3 pr-10 text-sm focus:border-brand-400 focus:outline-none">
                        <option value="">{{ __('pages.dash.mana_mana_negeri') }}</option>
                        @foreach ($states as $state)
                            <option value="{{ $state }}" @selected($filters['state'] === $state)>{{ $state }}</option>
                        @endforeach
                    </select>
                </div>

                <fieldset class="flex flex-col gap-3">
                    <legend class="font-semibold">{{ __('marketplace.filters.price') }}</legend>
                    <p class="text-sm text-ink-muted">{{ __('marketplace.filters.price_hint') }}</p>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex flex-col gap-1 rounded-xl border border-line px-4 py-2 focus-within:border-brand-400">
                            <span class="text-xs text-ink-muted">{{ __('marketplace.filters.minimum') }}</span>
                            <input type="number" name="min_price" min="0" step="50" value="{{ $filters['min_price'] }}" placeholder="0" class="bg-transparent text-sm focus:outline-none">
                        </label>
                        <label class="flex flex-col gap-1 rounded-xl border border-line px-4 py-2 focus-within:border-brand-400">
                            <span class="text-xs text-ink-muted">{{ __('marketplace.filters.maximum') }}</span>
                            <input type="number" name="max_price" min="0" step="50" value="{{ $filters['max_price'] }}" placeholder="{{ __('marketplace.filters.no_limit') }}" class="bg-transparent text-sm focus:outline-none">
                        </label>
                    </div>
                </fieldset>

                <fieldset class="flex flex-col gap-3">
                    <legend class="font-semibold">{{ __('marketplace.filters.min_rating') }}</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['' => __('marketplace.filters.all'), '4' => '4.0+', '4.5' => '4.5+', '4.8' => '4.8+'] as $value => $label)
                            <label class="cursor-pointer rounded-full border border-line px-4 py-2 text-sm transition has-checked:border-brand-600 has-checked:bg-brand-600 has-checked:text-white hover:border-brand-400">
                                <input type="radio" name="min_rating" value="{{ $value }}" class="sr-only" @checked((string) $filters['min_rating'] === (string) $value)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset class="flex flex-col gap-3">
                    <legend class="font-semibold">{{ __('marketplace.filters.tier') }}</legend>
                    <div class="flex flex-wrap gap-2">
                        <label class="cursor-pointer rounded-full border border-line px-4 py-2 text-sm transition has-checked:border-brand-600 has-checked:bg-brand-600 has-checked:text-white hover:border-brand-400">
                            <input type="radio" name="tier" value="" class="sr-only" @checked(! $filters['tier'])>
                            {{ __('marketplace.filters.all') }}
                        </label>
                        @foreach ($tiers as $tier)
                            <label class="cursor-pointer rounded-full border border-line px-4 py-2 text-sm transition has-checked:border-brand-600 has-checked:bg-brand-600 has-checked:text-white hover:border-brand-400">
                                <input type="radio" name="tier" value="{{ $tier->value }}" class="sr-only" @checked($filters['tier'] === $tier->value)>
                                @if ($tier === \App\Enums\VendorTier::Recommended)🏆 @endif{{ $tier->label() }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="flex flex-col gap-2">
                    <label for="sort" class="font-semibold">{{ __('marketplace.filters.order') }}</label>
                    <select id="sort" name="sort" class="nk-select rounded-xl border border-line bg-surface px-4 py-3 pr-10 text-sm focus:border-brand-400 focus:outline-none">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-between border-t border-line px-6 py-4">
                <a href="{{ route('vendors.index') }}" class="text-sm font-medium underline underline-offset-4">{{ __('marketplace.filters.clear') }}</a>
                <button type="submit" class="rounded-full bg-brand-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-brand-700">{{ __('marketplace.filters.show') }}</button>
            </div>
        </form>
    </dialog>

    <x-site.footer />
    <x-site.mobile-nav />
</x-layouts.app>
