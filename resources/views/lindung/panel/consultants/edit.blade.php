<x-layouts.lindung :title="$consultant->full_name" :heading="$consultant->full_name" :subheading="$consultant->consultant_code">
    <x-slot:actions>
        <x-admin.status-pill :label="$standing['label']" :tone="$standing['tone']" />
    </x-slot:actions>

    <div class="flex min-w-0 flex-col gap-6 break-words">
        <section class="rounded-2xl border border-line bg-surface-raised p-5">
            <h2 class="font-semibold">{{ __('lindung.panel.consultants.licenses') }}</h2>
            <p class="mt-1 text-sm text-ink-muted">{{ __('lindung.panel.consultants.licenses_help') }}</p>

            @if ($consultant->licenses->isEmpty())
                <p class="mt-4 text-sm text-ink-muted">{{ __('lindung.panel.consultants.no_licenses') }}</p>
            @else
                <ul class="mt-4 flex flex-col gap-3 text-sm">
                    @foreach ($consultant->licenses->sortByDesc('valid_from') as $license)
                        <li class="flex min-w-0 flex-col gap-3 rounded-xl border border-line p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="font-medium">{{ $license->operator_name }} · {{ $license->registration_number }}</p>
                                <p class="text-xs text-ink-muted">
                                    {{ $license->qualification_type }} ·
                                    {{ $license->valid_from->translatedFormat('j M Y') }} – {{ $license->valid_until?->translatedFormat('j M Y') ?? __('lindung.panel.consultants.no_expiry') }}
                                    @if ($license->verifiedBy)
                                        · {{ __('lindung.panel.consultants.checked_by', ['name' => $license->verifiedBy->name, 'date' => $license->verified_at->translatedFormat('j M Y')]) }}
                                    @endif
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                @if ($license->verification_status === App\Enums\Lindung\LicenseStatus::Verified && ! $license->isInForce())
                                    <x-admin.status-pill :label="__('lindung.panel.consultants.not_in_force')" tone="amber" />
                                @else
                                    <x-admin.status-pill :label="$license->verification_status->label()" :tone="match ($license->verification_status) { App\Enums\Lindung\LicenseStatus::Verified => 'emerald', App\Enums\Lindung\LicenseStatus::Rejected => 'red', default => 'sky' }" />
                                @endif
                                @if ($canEdit && $license->verification_status === App\Enums\Lindung\LicenseStatus::Pending)
                                    @foreach (['verified', 'rejected'] as $decision)
                                        <form method="POST" action="{{ route('lindung.panel.consultants.licenses.review', [$consultant, $license]) }}">
                                            @csrf
                                            <input type="hidden" name="decision" value="{{ $decision }}">
                                            <button class="rounded-full border border-line px-3 py-1.5 text-xs font-medium transition {{ $decision === 'verified' ? 'hover:border-brand-400 hover:text-brand-700' : 'hover:border-red-300 hover:text-red-700' }}">{{ __('lindung.panel.consultants.decide_'.$decision) }}</button>
                                        </form>
                                    @endforeach
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($form)
            {{-- resources/js/components/admin/AdminSettingsPage.vue --}}
            <div class="min-w-0" data-vue="admin-settings-page" data-props="@vueProps($form)"></div>
        @endif
    </div>
</x-layouts.lindung>
