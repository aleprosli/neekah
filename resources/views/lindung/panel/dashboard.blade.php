<x-layouts.lindung :title="__('lindung.panel.name')" :heading="__('lindung.panel.dashboard.heading')" :subheading="__('lindung.panel.dashboard.subheading')">
    @if ($agenda)
        <div class="mb-6 flex min-w-0 flex-col gap-6">
            <div class="grid min-w-0 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-stat-card :label="__('lindung.panel.dashboard.my_open_leads')" :value="number_format($agenda['open_leads'])" :hint="__('lindung.panel.dashboard.my_open_leads_hint')" />
                <x-stat-card :label="__('lindung.panel.dashboard.awaiting')" :value="number_format($agenda['awaiting'])" :hint="__('lindung.panel.dashboard.awaiting_hint')" />
                <x-stat-card :label="__('lindung.panel.dashboard.applications_active')" :value="number_format($agenda['applications_active'])" :hint="__('lindung.panel.dashboard.applications_active_hint')" />
                <x-stat-card :label="__('lindung.panel.dashboard.applications_issued')" :value="number_format($agenda['applications_issued'])" :hint="__('lindung.panel.dashboard.applications_issued_hint')" />
            </div>

            <div class="grid min-w-0 gap-6 lg:grid-cols-2">
                <section class="min-w-0 rounded-2xl border border-line bg-surface-raised p-5">
                    <h2 class="font-semibold">{{ __('lindung.panel.dashboard.upcoming') }}</h2>
                    @forelse ($agenda['consultations'] as $consultation)
                        <a href="{{ route('lindung.panel.leads.show', $consultation->lead) }}" class="mt-3 flex min-w-0 items-center justify-between gap-3 rounded-xl border border-line p-3 text-sm transition hover:border-brand-300">
                            <span class="min-w-0">
                                <span class="block font-medium">{{ $consultation->scheduled_at->translatedFormat('D, j M · g:i A') }}</span>
                                <span class="block text-xs text-ink-muted">{{ $consultation->lead->lead_reference }} · {{ $consultation->lead->category->name }} · {{ $consultation->consultation_type->label() }}</span>
                            </span>
                            <span class="shrink-0 text-brand-700" aria-hidden="true">→</span>
                        </a>
                    @empty
                        <p class="mt-3 text-sm text-ink-muted">{{ __('lindung.panel.dashboard.no_upcoming') }}</p>
                    @endforelse
                </section>

                <section class="min-w-0 rounded-2xl border border-line bg-surface-raised p-5">
                    <h2 class="font-semibold">{{ __('lindung.panel.dashboard.to_follow_up') }}</h2>
                    @forelse ($agenda['follow_ups'] as $followUp)
                        <a href="{{ route('lindung.panel.leads.show', $followUp->lead) }}" class="mt-3 flex min-w-0 items-center justify-between gap-3 rounded-xl border p-3 text-sm transition hover:border-brand-300 {{ $followUp->isOverdue() ? 'border-red-200 bg-red-50' : 'border-line' }}">
                            <span class="min-w-0">
                                <span class="block font-medium">{{ $followUp->title }}</span>
                                <span class="block text-xs {{ $followUp->isOverdue() ? 'font-semibold text-red-700' : 'text-ink-muted' }}">{{ $followUp->isOverdue() ? __('lindung.panel.work.overdue').' · ' : '' }}{{ $followUp->lead->lead_reference }} · {{ $followUp->due_at->translatedFormat('j M, g:i A') }}</span>
                            </span>
                            <span class="shrink-0 text-brand-700" aria-hidden="true">→</span>
                        </a>
                    @empty
                        <p class="mt-3 text-sm text-ink-muted">{{ __('lindung.panel.dashboard.no_follow_ups') }}</p>
                    @endforelse
                </section>
            </div>
        </div>
    @endif

    @if ($kpis === null && $agenda === null)
        <div class="max-w-2xl rounded-2xl border border-line bg-surface-raised p-6 text-sm text-ink-muted">
            {{ __('lindung.panel.dashboard.nothing_yet') }}
        </div>
    @elseif ($kpis !== null)
        <div class="grid min-w-0 gap-4 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ($kpis as $kpi)
                <x-stat-card :label="$kpi['label']" :value="number_format($kpi['value'])" :hint="$kpi['hint']" />
            @endforeach
        </div>

        <div class="mt-6 grid min-w-0 gap-6 lg:grid-cols-2">
            <section class="min-w-0 rounded-2xl border border-line bg-surface-raised p-5">
                <h2 class="font-semibold">{{ __('lindung.panel.dashboard.by_category') }}</h2>
                <div class="mt-4"><x-chart.bars :series="$byCategory" /></div>
            </section>
            <section class="min-w-0 rounded-2xl border border-line bg-surface-raised p-5">
                <h2 class="font-semibold">{{ __('lindung.panel.dashboard.by_source') }}</h2>
                <div class="mt-4"><x-chart.donut :series="$bySource" /></div>
            </section>
        </div>
    @endif
</x-layouts.lindung>
