<x-lindung.page :title="__('lindung.account.title')">
    <section class="mx-auto flex max-w-4xl min-w-0 flex-col gap-6 px-4 pt-24 pb-16 break-words sm:px-6 lg:pt-32">
        <div class="flex min-w-0 flex-col gap-2">
            <h1 class="font-display text-3xl font-semibold sm:text-4xl">{{ __('lindung.account.title') }}</h1>
            <p class="text-ink-muted">{{ __('lindung.account.lead') }}</p>
        </div>

        @if (session('status'))
            <p class="rounded-xl bg-brand-50 px-4 py-3 text-sm text-brand-800">{{ session('status') }}</p>
        @endif

        @forelse ($leads as $lead)
            <article class="flex min-w-0 flex-col gap-4 rounded-3xl border border-line bg-surface-raised p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-mono text-sm font-semibold tracking-wider">{{ $lead->lead_reference }}</p>
                        <h2 class="font-display text-xl font-semibold">{{ $lead->category->name }}</h2>
                        <p class="text-xs text-ink-muted">{{ __('lindung.account.sent_on', ['date' => $lead->submitted_at->translatedFormat('j M Y')]) }}</p>
                    </div>
                    <x-admin.status-pill :label="$lead->status->label()" :tone="$lead->status->isOpen() ? 'sky' : ($lead->status === App\Enums\Lindung\LeadStatus::Issued ? 'emerald' : 'muted')" />
                </div>

                <p class="text-sm">
                    @if ($lead->assignedConsultant)
                        {{ __('lindung.account.consultant', ['name' => $lead->assignedConsultant->full_name]) }}
                    @else
                        <span class="text-ink-muted">{{ __('lindung.account.waiting_consultant') }}</span>
                    @endif
                </p>

                @if ($lead->consultations->isNotEmpty())
                    <div class="flex min-w-0 flex-col gap-2">
                        <h3 class="text-sm font-semibold">{{ __('lindung.account.consultations') }}</h3>
                        @foreach ($lead->consultations as $consultation)
                            <div class="flex min-w-0 flex-col gap-1 rounded-xl bg-surface-muted p-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                                <span>{{ $consultation->scheduled_at->translatedFormat('l, j M Y · g:i A') }} · {{ $consultation->consultation_type->label() }}</span>
                                <span class="flex items-center gap-3">
                                    <x-admin.status-pill :label="$consultation->status->label()" :tone="$consultation->status === App\Enums\Lindung\ConsultationStatus::Completed ? 'emerald' : 'sky'" />
                                    @if ($consultation->meeting_link && $consultation->status === App\Enums\Lindung\ConsultationStatus::Scheduled)
                                        <a href="{{ $consultation->meeting_link }}" target="_blank" rel="noopener" class="text-brand-700 underline underline-offset-4">{{ __('lindung.panel.work.join_meeting') }}</a>
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($lead->applications->isNotEmpty())
                    <div class="flex min-w-0 flex-col gap-2">
                        <h3 class="text-sm font-semibold">{{ __('lindung.account.applications') }}</h3>
                        @foreach ($lead->applications as $application)
                            <div class="flex min-w-0 flex-col gap-3 rounded-xl bg-surface-muted p-3 text-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="min-w-0">
                                        <span class="block font-medium">{{ $application->planLabel() ?? $application->application_reference }}</span>
                                        <span class="block text-xs text-ink-muted">{{ $application->application_reference }}</span>
                                    </span>
                                    <x-admin.status-pill :label="$application->status->label()" :tone="$application->status->tone()" />
                                </div>
                                <ol class="flex flex-col gap-1 border-l-2 border-gold-300 pl-3 text-xs text-ink-muted">
                                    @foreach ($application->statusLogs->filter(fn ($log) => $log->to_status->isVisibleToCustomer()) as $log)
                                        <li>{{ $log->to_status->label() }} · {{ $log->changed_at->translatedFormat('j M Y') }}</li>
                                    @endforeach
                                </ol>
                            </div>
                        @endforeach
                        <p class="text-xs text-ink-muted">{{ __('lindung.account.applications_note') }}</p>
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-3xl border border-line bg-surface-raised p-6 text-sm text-ink-muted">
                {{ __('lindung.account.empty') }}
                <a href="{{ route('lindung.index') }}" class="font-medium text-brand-700 underline underline-offset-4">{{ __('lindung.account.ask') }}</a>
            </div>
        @endforelse

        <form method="POST" action="{{ route('lindung.account.marketing') }}" class="flex min-w-0 flex-col gap-3 rounded-3xl border border-line bg-surface-raised p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
            @csrf
            <input type="hidden" name="marketing" value="{{ $marketing ? '0' : '1' }}">
            <div class="min-w-0">
                <h2 class="font-semibold">{{ __('lindung.account.marketing_title') }}</h2>
                <p class="text-sm text-ink-muted">{{ $marketing ? __('lindung.account.marketing_is_on') : __('lindung.account.marketing_is_off') }}</p>
            </div>
            <button class="shrink-0 self-start rounded-full border border-line px-4 py-2 text-sm font-medium transition hover:border-brand-400 hover:text-brand-700">{{ $marketing ? __('lindung.account.marketing_stop') : __('lindung.account.marketing_start') }}</button>
        </form>

        <p class="text-xs text-ink-muted">{{ __('lindung.account.guest_note') }}</p>
    </section>
</x-lindung.page>
