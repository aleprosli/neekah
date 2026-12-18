@props(['placement' => 'marketplace'])

{{-- A thin strip that sends visitors from a wedding page to Neekah Lindung,
     with the Neekah × Putera Empire lockup, above the marketplace hero. Never
     between results, so it never breaks the scroll through vendors. The
     footer keeps a plain text link instead. The full card is x-lindung.promo-card. Shown
     only while Lindung's public pages are open, like the menu and footer
     links. The UTM tags land in LeadAttribution, so a lead it brings shows
     where it came from. The headline reuses approved Lindung wording: no new
     takaful claim. --}}
@if (app(App\Support\Lindung\LindungSettings::class)->isEnabled())
    <a
        href="{{ route('lindung.index', ['utm_source' => 'neekah', 'utm_medium' => 'banner', 'utm_campaign' => 'putera-empire', 'utm_content' => $placement]) }}"
        data-lindung-banner="{{ $placement }}"
        aria-label="{{ __('lindung.promo.logo_alt') }}: {{ __('lindung.hero.title') }}"
        {{ $attributes->class(['group inline-flex max-w-full items-center gap-3 rounded-full border border-gold-300/50 bg-linear-to-r from-brand-900 via-brand-800 to-ink py-1.5 pr-1.5 pl-4 text-left shadow-md shadow-brand-900/15 transition hover:border-gold-300 hover:shadow-lg sm:gap-4']) }}
    >
        {{-- Below lg the headline sits under the logo, so a phone still reads
             what the strip is about; from lg it runs beside it. --}}
        <span class="flex min-w-0 flex-1 flex-col items-center gap-1 py-0.5 text-center lg:flex-none lg:py-0">
            <img src="{{ asset('img/logo/neekah-x-putera-empire-on-dark.svg') }}" alt="" width="898" height="120" class="h-5 w-auto max-w-full sm:h-6 lg:h-7" decoding="async">
            <span class="text-[10px] leading-tight font-medium text-pretty text-white/85 sm:text-xs lg:hidden">{{ __('lindung.hero.title') }}</span>
        </span>

        <span class="hidden h-5 w-px shrink-0 bg-gold-300/40 lg:block" aria-hidden="true"></span>
        <span class="hidden truncate text-sm font-medium text-white/90 lg:block">{{ __('lindung.hero.title') }}</span>

        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-gold-400 p-2 text-xs font-semibold text-brand-900 transition group-hover:bg-gold-300 sm:px-4">
            <span class="hidden sm:inline">{{ __('lindung.promo.cta') }}</span>
            <svg class="size-3.5 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </span>
    </a>
@endif
