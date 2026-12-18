@props(['placement' => 'marketplace-bottom'])

{{-- The full Neekah Lindung card with the Neekah × Putera Empire lockup, for
     the end of a list: on the marketplace it sits under the vendor grid,
     before the page links, so it never breaks the scroll through vendors.
     The thin strip is x-lindung.promo-strip. Shown
     only while Lindung's public pages are open. The UTM tags land in
     LeadAttribution, and utm_content tells this card from the strip.
     Headline and body reuse approved Lindung wording: no new takaful claim. --}}
@if (app(App\Support\Lindung\LindungSettings::class)->isEnabled())
    <a
        href="{{ route('lindung.index', ['utm_source' => 'neekah', 'utm_medium' => 'banner', 'utm_campaign' => 'putera-empire', 'utm_content' => $placement]) }}"
        data-lindung-banner="{{ $placement }}"
        {{ $attributes->class(['group relative flex flex-col gap-4 overflow-hidden rounded-3xl border border-gold-300/50 bg-linear-to-br from-brand-900 via-brand-800 to-ink p-5 text-surface transition hover:border-gold-300 hover:shadow-lg hover:shadow-brand-900/30 sm:flex-row sm:items-center sm:gap-7 sm:px-7 sm:py-6']) }}
    >
        <img src="{{ asset('img/decor/botanical-corner.svg') }}" alt="" class="pointer-events-none absolute -top-20 -right-24 w-72 scale-x-[-1] opacity-10" decoding="async">

        <img src="{{ asset('img/logo/neekah-x-putera-empire-on-dark.svg') }}" alt="{{ __('lindung.promo.logo_alt') }}" width="898" height="120" class="relative h-10 w-auto max-w-full shrink-0 self-start sm:h-12 sm:self-center" decoding="async">

        <span class="relative hidden h-14 w-px shrink-0 bg-gold-300/40 sm:block" aria-hidden="true"></span>

        <span class="relative min-w-0 flex-1">
            <span class="block text-[11px] font-semibold tracking-[0.25em] text-gold-300 uppercase">{{ __('lindung.promo.eyebrow') }}</span>
            <span class="mt-1 block font-display text-lg leading-snug font-semibold text-white text-balance sm:text-xl">{{ __('lindung.hero.title') }}</span>
            <span class="mt-0.5 block text-sm text-surface/75">{{ __('pages.features.menu.lindung_body') }}</span>
        </span>

        <span class="relative inline-flex shrink-0 items-center gap-2 self-start rounded-full bg-gold-400 px-5 py-2.5 text-sm font-semibold text-brand-900 transition group-hover:bg-gold-300 sm:self-center">
            {{ __('lindung.promo.cta') }}
            <svg class="size-4 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </span>
    </a>
@endif
