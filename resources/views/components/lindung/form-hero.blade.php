@props(['title', 'lead', 'form', 'agency' => null, 'crumb' => null, 'icon' => 'shield'])

{{-- The top of every Lindung page: the promise on the left and the
     consultation request right beside it, so asking is the first thing on the
     page. On a phone the headline comes first and the form straight after.
     The form is resources/js/components/lindung/LindungConsultationForm.vue. --}}
<section id="konsultasi" class="relative scroll-mt-20 overflow-hidden">
    <img src="{{ asset('img/decor/botanical-corner.svg') }}" alt="" class="pointer-events-none absolute -bottom-24 -left-28 w-80 opacity-20 sm:w-[30rem]" decoding="async">
    <img src="{{ asset('img/decor/botanical-corner.svg') }}" alt="" class="pointer-events-none absolute -top-32 -right-36 w-80 scale-x-[-1] opacity-10 sm:w-[28rem]" decoding="async">

    <div class="relative mx-auto grid max-w-7xl min-w-0 items-center gap-10 px-4 pt-24 pb-14 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,34rem)] lg:gap-14 lg:px-8 lg:pt-32 lg:pb-20">
        <div class="flex min-w-0 flex-col items-start gap-5">
            @if ($crumb)
                <nav class="text-sm text-ink-muted" aria-label="{{ __('lindung.breadcrumb') }}">
                    <a href="{{ route('lindung.index') }}" class="transition hover:text-brand-700">{{ __('lindung.name') }}</a>
                    <span class="px-1.5 text-gold-500" aria-hidden="true">/</span>
                    <span class="text-ink">{{ $crumb }}</span>
                </nav>
            @endif

            <span class="inline-flex items-center gap-2 rounded-full border border-gold-300 bg-surface-raised px-4 py-1.5 text-sm font-semibold text-brand-700 shadow-sm">
                <x-nav-icon :name="$icon" class="size-4" />
                {{ $crumb ?? __('lindung.name') }}
            </span>

            <h1 class="font-display text-4xl leading-tight font-semibold tracking-tight text-balance sm:text-5xl">{{ $title }}</h1>

            <p class="max-w-xl text-lg text-ink-muted text-pretty">{{ $lead }}</p>

            <ul class="flex flex-col gap-2 text-sm">
                @foreach (['free', 'appointed', 'no_medical'] as $promise)
                    <li class="flex items-start gap-2"><x-nav-icon name="check" class="mt-0.5 size-4 shrink-0 text-gold-600" /><span>{{ __('lindung.hero.promises.'.$promise) }}</span></li>
                @endforeach
            </ul>

            @if ($agency)
                <p class="text-xs break-words text-ink-muted">{{ __('lindung.hero.agency', ['agency' => $agency['name']]) }}@if ($agency['registration']) · {{ $agency['registration'] }}@endif</p>
            @endif
        </div>

        <div class="min-w-0" data-vue="lindung-consultation-form" data-props="@vueProps($form)">
            <p class="rounded-3xl border border-gold-300 bg-surface-raised p-6 text-sm text-ink-muted">{{ __('lindung.consultation.loading') }}</p>
        </div>
    </div>
</section>
