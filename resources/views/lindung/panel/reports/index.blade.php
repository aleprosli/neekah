@php
    $percent = fn (?float $value): string => $value === null ? '—' : number_format($value, 1).'%';
    $kpis = [
        ['key' => 'leads', 'value' => number_format($totals['leads'])],
        ['key' => 'customers', 'value' => number_format($totals['customers'])],
        ['key' => 'contacted', 'value' => number_format($totals['contacted'])],
        ['key' => 'consulted', 'value' => number_format($totals['consulted'])],
        ['key' => 'applied', 'value' => number_format($totals['applied'])],
        ['key' => 'issued', 'value' => number_format($totals['issued'])],
        ['key' => 'conversion', 'value' => $percent($totals['conversion'])],
        ['key' => 'assigned', 'value' => number_format($totals['assigned'])],
    ];
@endphp

<x-layouts.lindung :title="__('lindung.panel.nav.reports')" :heading="__('lindung.panel.reports.heading')" :subheading="$report->consultant ? __('lindung.panel.reports.subheading_own') : __('lindung.panel.reports.subheading')">
    <form method="GET" class="mb-6 flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-surface-raised p-4 sm:flex-row sm:flex-wrap sm:items-end">
        <x-form.select name="period" :label="__('lindung.panel.reports.period')" class="sm:min-w-48">
            @foreach (App\Support\Lindung\ReportPeriod::PRESETS as $preset)
                <option value="{{ $preset }}" @selected($period->preset === $preset)>{{ __('lindung.panel.reports.presets.'.$preset) }}</option>
            @endforeach
        </x-form.select>
        <x-form.field type="date" name="from" :label="__('lindung.panel.reports.from')" :value="$period->from->toDateString()" />
        <x-form.field type="date" name="until" :label="__('lindung.panel.reports.until')" :value="$period->until->toDateString()" />
        <button class="rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">{{ __('lindung.panel.reports.apply') }}</button>
        <p class="text-xs text-ink-muted sm:basis-full">{{ __('lindung.panel.reports.custom_help') }} · {{ $period->label() }}</p>
    </form>

    <div class="grid min-w-0 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($kpis as $kpi)
            <x-stat-card :label="__('lindung.panel.reports.kpi.'.$kpi['key'])" :value="$kpi['value']" :hint="__('lindung.panel.reports.kpi_hint.'.$kpi['key'])" />
        @endforeach
    </div>

    <div class="mt-6 grid min-w-0 gap-6 lg:grid-cols-2">
        <section class="min-w-0 rounded-2xl border border-line bg-surface-raised p-5">
            <h2 class="font-semibold">{{ __('lindung.panel.reports.trend') }}</h2>
            <div class="mt-4"><x-chart.line :series="$trend" :format="fn ($value) => number_format((float) $value)" /></div>
        </section>
        <section class="min-w-0 rounded-2xl border border-line bg-surface-raised p-5">
            <h2 class="font-semibold">{{ __('lindung.panel.reports.funnel') }}</h2>
            <div class="mt-4"><x-chart.bars :series="$funnel" /></div>
        </section>
        <section class="min-w-0 rounded-2xl border border-line bg-surface-raised p-5">
            <h2 class="font-semibold">{{ __('lindung.panel.dashboard.by_category') }}</h2>
            <div class="mt-4"><x-chart.bars :series="$byCategory" /></div>
        </section>
        <section class="min-w-0 rounded-2xl border border-line bg-surface-raised p-5">
            <h2 class="font-semibold">{{ __('lindung.panel.reports.application_statuses') }}</h2>
            <p class="text-xs text-ink-muted">{{ __('lindung.panel.reports.application_statuses_help') }}</p>
            <div class="mt-4"><x-chart.donut :series="$applicationStatuses" /></div>
        </section>
    </div>

    @foreach ([
        'consultants' => ['rows' => $consultants, 'columns' => ['consultant' => 'name', 'assigned' => 'assigned', 'reached' => 'reached', 'response_hours' => 'response_hours', 'held' => 'held', 'applied' => 'applied', 'issued' => 'issued', 'overdue' => 'overdue']],
        'sources' => ['rows' => $attribution['sources'], 'columns' => ['source' => 'label', 'leads' => 'leads', 'consulted' => 'consulted', 'applied' => 'applied', 'issued' => 'issued', 'conversion' => 'conversion']],
        'campaigns' => ['rows' => $attribution['campaigns'], 'columns' => ['campaign' => 'label', 'leads' => 'leads', 'consulted' => 'consulted', 'applied' => 'applied', 'issued' => 'issued', 'conversion' => 'conversion']],
    ] as $table => $spec)
        <section class="mt-6 min-w-0 rounded-2xl border border-line bg-surface-raised p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="font-semibold">{{ __('lindung.panel.reports.tables.'.$table) }}</h2>
                    <p class="text-xs text-ink-muted">{{ __('lindung.panel.reports.tables_help.'.$table) }}</p>
                </div>
                @if ($canExport)
                    <a href="{{ route('lindung.panel.reports.export', ['type' => $table, ...$period->query()]) }}" class="shrink-0 rounded-full border border-line px-3 py-1.5 text-xs font-medium transition hover:border-brand-400 hover:text-brand-700">{{ __('lindung.panel.reports.download') }}</a>
                @endif
            </div>

            @if ($spec['rows'] === [])
                <p class="mt-4 text-sm text-ink-muted">{{ __('lindung.panel.reports.empty') }}</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[36rem] text-left text-sm">
                        <thead class="text-xs text-ink-muted">
                            <tr>
                                @foreach ($spec['columns'] as $heading => $key)
                                    <th class="border-b border-line py-2 pr-4 font-medium">{{ __('lindung.panel.reports.columns.'.$heading) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($spec['rows'] as $row)
                                <tr>
                                    @foreach ($spec['columns'] as $heading => $key)
                                        <td class="border-b border-line py-2 pr-4 {{ $loop->first ? 'font-medium' : 'tabular-nums' }}">
                                            @if ($key === 'conversion')
                                                {{ $percent($row[$key]) }}
                                            @elseif ($key === 'response_hours')
                                                {{ $row[$key] === null ? '—' : __('lindung.panel.reports.hours', ['hours' => number_format($row[$key], 1)]) }}
                                            @else
                                                {{ $row[$key] }}
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endforeach

    @if ($canExport)
        <section class="mt-6 flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-surface-raised p-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h2 class="font-semibold">{{ __('lindung.panel.reports.tables.leads') }}</h2>
                <p class="text-xs text-ink-muted">{{ __('lindung.panel.reports.tables_help.leads') }}</p>
            </div>
            <a href="{{ route('lindung.panel.reports.export', ['type' => 'leads', ...$period->query()]) }}" class="shrink-0 self-start rounded-full border border-line px-3 py-1.5 text-xs font-medium transition hover:border-brand-400 hover:text-brand-700">{{ __('lindung.panel.reports.download') }}</a>
        </section>
    @endif
</x-layouts.lindung>
