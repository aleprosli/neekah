<x-layouts.lindung :title="$lead->lead_reference" :heading="$lead->lead_reference" :subheading="__('lindung.panel.leads.submitted_on', ['category' => $lead->category->name, 'date' => $lead->submitted_at->translatedFormat('j M Y, g:i A')])">
    <x-slot:actions>
        <x-admin.status-pill :label="$lead->status->label()" :tone="$lead->status === App\Enums\Lindung\LeadStatus::New ? 'amber' : ($lead->status->isOpen() ? 'sky' : 'muted')" />
    </x-slot:actions>

    @if ($errors->any())
        <ul class="mb-6 flex flex-col gap-1 rounded-xl bg-brand-50 p-3 text-sm text-brand-800">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @if ($canRespond && $awaitingAcceptance)
        <div class="mb-6 flex flex-col gap-3 rounded-2xl border border-gold-300 bg-gold-50 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <p class="font-semibold">{{ __('lindung.panel.work.awaiting_title') }}</p>
                <p class="text-sm text-ink-muted">{{ __('lindung.panel.work.awaiting_body') }}</p>
            </div>
            <form method="POST" action="{{ route('lindung.panel.leads.accept', $lead) }}" class="shrink-0">
                @csrf
                <button class="w-full rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700 sm:w-auto">{{ __('lindung.panel.work.accept') }}</button>
            </form>
        </div>
    @endif

    <div class="grid min-w-0 gap-6 break-words lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="flex min-w-0 flex-col gap-6">
            <section class="rounded-2xl border border-line bg-surface-raised p-5">
                <h2 class="font-semibold">{{ __('lindung.panel.leads.customer') }}</h2>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-ink-muted">{{ ucfirst(__('lindung.form.full_name')) }}</dt><dd class="font-medium">{{ $lead->customer->full_name }}</dd></div>
                    <div><dt class="text-ink-muted">{{ ucfirst(__('lindung.form.phone')) }}</dt><dd class="font-medium"><a href="tel:{{ $lead->customer->phone }}" class="text-brand-700 underline underline-offset-4">{{ $lead->customer->phone }}</a></dd></div>
                    <div><dt class="text-ink-muted">{{ ucfirst(__('lindung.form.email')) }}</dt><dd class="font-medium">{{ $lead->customer->email ?? '—' }}</dd></div>
                    <div><dt class="text-ink-muted">{{ ucfirst(__('lindung.panel.leads.age')) }}</dt><dd class="font-medium">{{ $lead->customer->date_of_birth ? __('lindung.panel.leads.age_value', ['age' => (int) $lead->customer->date_of_birth->diffInYears(today()), 'date' => $lead->customer->date_of_birth->translatedFormat('j M Y')]) : '—' }}</dd></div>
                    <div><dt class="text-ink-muted">{{ ucfirst(__('lindung.form.smoker_status')) }}</dt><dd class="font-medium">{{ $lead->customer->smoker_status?->label() ?? '—' }}</dd></div>
                    <div><dt class="text-ink-muted">{{ ucfirst(__('lindung.form.state')) }}</dt><dd class="font-medium">{{ $lead->customer->state ?? '—' }}</dd></div>
                    <div><dt class="text-ink-muted">{{ ucfirst(__('lindung.form.monthly_income')) }}</dt><dd class="font-medium">{{ $lead->customer->monthly_income?->label() ?? '—' }}</dd></div>
                    <div><dt class="text-ink-muted">{{ ucfirst(__('lindung.form.marital_status')) }}</dt><dd class="font-medium">{{ $lead->customer->marital_status?->label() ?? '—' }}</dd></div>
                    <div><dt class="text-ink-muted">{{ __('lindung.panel.leads.account') }}</dt><dd class="font-medium">{{ $lead->customer->user ? __('lindung.panel.leads.account_linked') : __('lindung.panel.leads.account_guest') }}</dd></div>
                </dl>
            </section>

            <section class="rounded-2xl border border-line bg-surface-raised p-5">
                <h2 class="font-semibold">{{ __('lindung.panel.leads.request') }}</h2>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-ink-muted">{{ ucfirst(__('lindung.form.category')) }}</dt><dd class="font-medium">{{ $lead->category->name }}</dd></div>
                    <div><dt class="text-ink-muted">{{ ucfirst(__('lindung.form.contact_time')) }}</dt><dd class="font-medium">{{ $lead->preferred_contact_time?->label() ?? '—' }}</dd></div>
                    <div><dt class="text-ink-muted">{{ ucfirst(__('lindung.form.budget_range')) }}</dt><dd class="font-medium">{{ $lead->budget_range?->label() ?? '—' }}</dd></div>
                    <div><dt class="text-ink-muted">{{ __('lindung.panel.leads.priority') }}</dt><dd class="font-medium">{{ $lead->priority->label() }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-ink-muted">{{ ucfirst(__('lindung.form.message')) }}</dt><dd class="font-medium whitespace-pre-line">{{ $lead->enquiry_purpose ?? '—' }}</dd></div>
                </dl>
            </section>

            <section class="rounded-2xl border border-line bg-surface-raised p-5">
                <h2 class="font-semibold">{{ __('lindung.panel.work.consultations') }}</h2>
                @if ($lead->consultations->isEmpty())
                    <p class="mt-3 text-sm text-ink-muted">{{ __('lindung.panel.work.no_consultations') }}</p>
                @else
                    <ul class="mt-4 flex flex-col gap-3 text-sm">
                        @foreach ($lead->consultations as $consultation)
                            <li class="flex min-w-0 flex-col gap-2 rounded-xl border border-line p-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-medium">{{ $consultation->consultation_type->label() }} · {{ $consultation->scheduled_at->translatedFormat('j M Y, g:i A') }}</span>
                                    <x-admin.status-pill :label="$consultation->status->label()" :tone="match ($consultation->status) { App\Enums\Lindung\ConsultationStatus::Scheduled => 'sky', App\Enums\Lindung\ConsultationStatus::Completed => 'emerald', default => 'muted' }" />
                                </div>
                                @if ($consultation->meeting_link)
                                    <a href="{{ $consultation->meeting_link }}" class="self-start text-brand-700 underline underline-offset-4" target="_blank" rel="noopener">{{ __('lindung.panel.work.join_meeting') }}</a>
                                @endif
                                @if ($consultation->notes)
                                    <p class="whitespace-pre-line text-ink-muted">{{ $consultation->notes }}</p>
                                @endif
                                @if ($consultation->status === App\Enums\Lindung\ConsultationStatus::Scheduled)
                                    <form method="POST" action="{{ route('lindung.panel.leads.consultations.close', [$lead, $consultation]) }}" class="flex flex-col gap-2 border-t border-line pt-3">
                                        @csrf
                                        <x-form.textarea name="notes" :label="__('lindung.panel.work.notes')" :rows="2" :help="__('lindung.panel.work.notes_help')" />
                                        <div class="flex flex-wrap gap-2">
                                            <button name="outcome" value="completed" class="rounded-full bg-brand-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-700">{{ __('lindung.panel.work.mark_completed') }}</button>
                                            <button name="outcome" value="cancelled" class="rounded-full border border-line px-4 py-2 text-xs font-medium transition hover:border-red-300 hover:text-red-700">{{ __('lindung.panel.work.mark_cancelled') }}</button>
                                        </div>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($lead->status->isOpen() && $lead->assigned_consultant_id)
                    <details class="mt-4 rounded-xl bg-surface-muted p-4" @if ($errors->hasAny(['scheduled_at', 'consultation_type', 'meeting_link'])) open @endif>
                        <summary class="cursor-pointer text-sm font-semibold text-brand-700">{{ __('lindung.panel.work.book_consultation') }}</summary>
                        <form method="POST" action="{{ route('lindung.panel.leads.consultations.store', $lead) }}" class="mt-4 grid min-w-0 gap-4 sm:grid-cols-2">
                            @csrf
                            <x-form.field type="datetime-local" name="scheduled_at" :label="__('lindung.panel.work.scheduled_at')" :min="now()->format('Y-m-d\\TH:i')" required />
                            <x-form.select name="consultation_type" :label="__('lindung.panel.work.consultation_type')" required>
                                @foreach ($consultationTypes as $type)
                                    <option value="{{ $type->value }}" @selected(old('consultation_type') === $type->value)>{{ $type->label() }}</option>
                                @endforeach
                            </x-form.select>
                            <div class="min-w-0 sm:col-span-2"><x-form.field type="url" name="meeting_link" :label="__('lindung.panel.work.meeting_link')" :help="__('lindung.panel.work.meeting_link_help')" placeholder="https://" /></div>
                            <div class="sm:col-span-2"><button class="rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">{{ __('lindung.panel.work.book') }}</button></div>
                        </form>
                    </details>
                @endif
            </section>

            <section id="permohonan" class="scroll-mt-24 rounded-2xl border border-line bg-surface-raised p-5">
                <h2 class="font-semibold">{{ __('lindung.panel.applications.heading') }}</h2>
                @if ($lead->applications->isEmpty())
                    <p class="mt-3 text-sm text-ink-muted">{{ __('lindung.panel.applications.none') }}</p>
                @endif

                @foreach ($lead->applications as $application)
                    <div class="mt-4 flex min-w-0 flex-col gap-3 rounded-xl border border-line p-4 text-sm">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-semibold">{{ $application->application_reference }}</p>
                                <p class="text-xs text-ink-muted">
                                    {{ $application->planLabel() ?? '—' }}
                                    @if ($application->operator_reference) · {{ __('lindung.panel.applications.operator_reference') }}: {{ $application->operator_reference }} @endif
                                </p>
                            </div>
                            <x-admin.status-pill :label="$application->status->label()" :tone="$application->status->tone()" />
                        </div>

                        <ol class="flex flex-col gap-2 border-l-2 border-gold-300 pl-3 text-xs">
                            @foreach ($application->statusLogs->sortByDesc('changed_at') as $log)
                                <li class="flex flex-col">
                                    <span class="font-medium">
                                        {{ $log->to_status->label() }}
                                        @if ($log->operator_confirmed)
                                            <span class="ml-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[0.65rem] font-semibold text-emerald-700">{{ __('lindung.panel.applications.operator_confirmed') }}</span>
                                        @endif
                                    </span>
                                    <span class="text-ink-muted">{{ $log->changed_at->translatedFormat('j M Y, g:i A') }}@if ($log->changedBy) · {{ $log->changedBy->name }}@endif</span>
                                    @if ($log->note)
                                        <span class="mt-0.5 whitespace-pre-line">{{ $log->note }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>

                        @unless ($application->status->isFinal())
                            <details class="rounded-xl bg-surface-muted p-3" @if ((string) old('application') === $application->application_reference && $errors->hasAny(['status', 'operator_reference', 'confirmed_with_operator', 'note'])) open @endif>
                                <summary class="cursor-pointer text-xs font-semibold text-brand-700">{{ __('lindung.panel.applications.update') }}</summary>
                                <form method="POST" action="{{ route('lindung.panel.leads.applications.status', [$lead, $application]) }}" class="mt-3 grid min-w-0 gap-3 sm:grid-cols-2">
                                    @csrf
                                    <input type="hidden" name="application" value="{{ $application->application_reference }}">
                                    <x-form.select name="status" :label="__('lindung.panel.leads.status')" required>
                                        <option value="">{{ __('lindung.panel.applications.choose_status') }}</option>
                                        @foreach ($applicationStatuses as $status)
                                            @continue($status === $application->status)
                                            <option value="{{ $status->value }}" data-operator="{{ $status->needsOperatorConfirmation() ? '1' : '0' }}" @selected(old('status') === $status->value)>{{ $status->label() }}{{ $status->needsOperatorConfirmation() ? ' *' : '' }}</option>
                                        @endforeach
                                    </x-form.select>
                                    <x-form.field name="operator_reference" :label="__('lindung.panel.applications.operator_reference')" :value="$application->operator_reference" />
                                    <div class="min-w-0 sm:col-span-2"><x-form.textarea name="note" :label="__('lindung.panel.applications.note')" :rows="2" :help="__('lindung.panel.applications.note_help')" /></div>
                                    @if ($canAssign)
                                        <label class="flex items-start gap-2 text-xs sm:col-span-2">
                                            <input type="checkbox" name="confirmed_with_operator" value="1" class="mt-0.5 accent-brand-600" @checked(old('confirmed_with_operator'))>
                                            <span>{{ __('lindung.panel.applications.confirm_label') }}</span>
                                        </label>
                                    @endif
                                    <p class="text-xs text-ink-muted sm:col-span-2">{{ $canAssign ? __('lindung.panel.applications.operator_hint_manager') : __('lindung.panel.applications.operator_hint_consultant') }}</p>
                                    <div class="sm:col-span-2"><button class="rounded-full bg-brand-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-700">{{ __('lindung.panel.applications.save') }}</button></div>
                                </form>
                            </details>
                        @endunless
                    </div>
                @endforeach

                @if ($lead->status->isOpen() && $lead->assigned_consultant_id)
                    <details class="mt-4 rounded-xl bg-surface-muted p-4" @if ($errors->hasAny(['product_id', 'plan_name'])) open @endif>
                        <summary class="cursor-pointer text-sm font-semibold text-brand-700">{{ __('lindung.panel.applications.open') }}</summary>
                        <form method="POST" action="{{ route('lindung.panel.leads.applications.store', $lead) }}" class="mt-4 grid min-w-0 gap-4 sm:grid-cols-2">
                            @csrf
                            @if ($products->isNotEmpty())
                                <x-form.select name="product_id" :label="__('lindung.panel.applications.product')">
                                    <option value="">{{ __('lindung.panel.applications.not_listed') }}</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" @selected((int) old('product_id') === $product->id)>{{ $product->name }}</option>
                                    @endforeach
                                </x-form.select>
                            @endif
                            <x-form.field name="plan_name" :label="__('lindung.panel.applications.plan_name')" :help="__('lindung.panel.applications.plan_name_help')" />
                            <div class="sm:col-span-2"><button class="rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">{{ __('lindung.panel.applications.open_submit') }}</button></div>
                        </form>
                    </details>
                @endif
            </section>

            <section class="rounded-2xl border border-line bg-surface-raised p-5">
                <h2 class="font-semibold">{{ __('lindung.panel.work.followups') }}</h2>
                @if ($lead->followUps->isEmpty())
                    <p class="mt-3 text-sm text-ink-muted">{{ __('lindung.panel.work.no_followups') }}</p>
                @else
                    <ul class="mt-4 flex flex-col gap-2 text-sm">
                        @foreach ($lead->followUps as $followUp)
                            <li class="flex min-w-0 flex-col gap-2 rounded-xl border border-line p-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <p class="font-medium @if ($followUp->status !== App\Enums\Lindung\FollowUpStatus::Pending) text-ink-muted line-through @endif">{{ $followUp->title }}</p>
                                    <p class="text-xs {{ $followUp->isOverdue() ? 'font-semibold text-red-700' : 'text-ink-muted' }}">{{ $followUp->isOverdue() ? __('lindung.panel.work.overdue').' · ' : '' }}{{ $followUp->due_at->translatedFormat('j M Y, g:i A') }}</p>
                                    @if ($followUp->description)
                                        <p class="mt-1 whitespace-pre-line text-ink-muted">{{ $followUp->description }}</p>
                                    @endif
                                </div>
                                @if ($followUp->status === App\Enums\Lindung\FollowUpStatus::Pending)
                                    <form method="POST" action="{{ route('lindung.panel.leads.followups.complete', [$lead, $followUp]) }}" class="shrink-0">
                                        @csrf
                                        <button class="rounded-full border border-line px-3 py-1.5 text-xs font-medium transition hover:border-brand-400 hover:text-brand-700">{{ __('lindung.panel.work.mark_done') }}</button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($lead->status->isOpen() && $lead->assigned_consultant_id)
                    <details class="mt-4 rounded-xl bg-surface-muted p-4" @if ($errors->hasAny(['title', 'due_at'])) open @endif>
                        <summary class="cursor-pointer text-sm font-semibold text-brand-700">{{ __('lindung.panel.work.add_followup') }}</summary>
                        <form method="POST" action="{{ route('lindung.panel.leads.followups.store', $lead) }}" class="mt-4 grid min-w-0 gap-4 sm:grid-cols-2">
                            @csrf
                            <x-form.field name="title" :label="__('lindung.panel.work.followup_title')" required />
                            <x-form.field type="datetime-local" name="due_at" :label="__('lindung.panel.work.due_at')" :min="now()->format('Y-m-d\\TH:i')" required />
                            <div class="min-w-0 sm:col-span-2"><x-form.textarea name="description" :label="__('lindung.panel.work.description')" :rows="2" /></div>
                            <div class="sm:col-span-2"><button class="rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">{{ __('lindung.panel.work.add') }}</button></div>
                        </form>
                    </details>
                @endif
            </section>

            <section class="rounded-2xl border border-line bg-surface-raised p-5">
                <h2 class="font-semibold">{{ __('lindung.panel.leads.timeline') }}</h2>
                <form method="POST" action="{{ route('lindung.panel.leads.activities.store', $lead) }}" class="mt-4 flex flex-col gap-3 rounded-xl bg-surface-muted p-4">
                    @csrf
                    <div class="flex flex-wrap gap-2">
                        @foreach ($activityTypes as $type)
                            <label class="cursor-pointer">
                                <input type="radio" name="activity_type" value="{{ $type->value }}" class="peer sr-only" @checked(old('activity_type', 'note') === $type->value) required>
                                <span class="inline-block rounded-full border border-line px-3 py-1.5 text-xs font-medium transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-800 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400">{{ $type->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-form.textarea name="description" :label="__('lindung.panel.work.what_happened')" :rows="2" required />
                    <p class="text-xs text-ink-muted">{{ __('lindung.panel.work.no_medical_notes') }}</p>
                    <div><button class="rounded-full bg-brand-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">{{ __('lindung.panel.work.log') }}</button></div>
                </form>
                <ol class="mt-4 flex flex-col gap-3 text-sm">
                    @foreach ($activities as $activity)
                        <li class="flex flex-col border-l-2 border-gold-300 pl-3">
                            <span class="font-medium">{{ $activity['type'] }}@if ($activity['by']) · {{ $activity['by'] }}@endif</span>
                            <span class="text-xs text-ink-muted">{{ $activity['at'] }}</span>
                            @if ($activity['description'])
                                <span class="mt-1 whitespace-pre-line">{{ $activity['description'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <aside class="flex min-w-0 flex-col gap-6">
            <section class="rounded-2xl border border-line bg-surface-raised p-5">
                <h2 class="font-semibold">{{ __('lindung.panel.work.consultant') }}</h2>
                <p class="mt-3 text-sm">
                    @if ($lead->assignedConsultant)
                        <span class="block font-medium">{{ $lead->assignedConsultant->full_name }}</span>
                        <span class="block text-xs text-ink-muted">{{ $lead->assignedConsultant->consultant_code }} · {{ $awaitingAcceptance ? __('lindung.panel.work.not_accepted_yet') : __('lindung.panel.work.accepted_short') }}</span>
                    @else
                        <span class="text-ink-muted">{{ __('lindung.panel.work.unassigned') }}</span>
                    @endif
                </p>

                @if ($canAssign && $lead->status->isOpen())
                    @if ($consultants->isEmpty())
                        <p class="mt-3 text-xs text-ink-muted">{{ __('lindung.panel.work.no_assignable') }}</p>
                    @else
                        <form method="POST" action="{{ route('lindung.panel.leads.assign', $lead) }}" class="mt-4 flex flex-col gap-3">
                            @csrf
                            <x-form.select name="consultant_id" :label="$lead->assignedConsultant ? __('lindung.panel.work.reassign_to') : __('lindung.panel.work.assign_to')" required>
                                <option value="">{{ __('lindung.panel.work.choose_consultant') }}</option>
                                @foreach ($consultants as $consultant)
                                    <option value="{{ $consultant->id }}" @selected((int) old('consultant_id') === $consultant->id) @disabled($consultant->id === $lead->assigned_consultant_id)>{{ $consultant->full_name }} ({{ trans_choice('lindung.panel.work.open_count', $consultant->open_leads, ['count' => $consultant->open_leads]) }})</option>
                                @endforeach
                            </x-form.select>
                            <button class="rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">{{ $lead->assignedConsultant ? __('lindung.panel.work.reassign') : __('lindung.panel.work.assign') }}</button>
                        </form>
                    @endif
                @endif

                @if ($canRespond)
                    <details class="mt-4" @if ($errors->has('reason')) open @endif>
                        <summary class="cursor-pointer text-xs font-semibold text-ink-muted hover:text-brand-700">{{ __('lindung.panel.work.ask_reassign') }}</summary>
                        <form method="POST" action="{{ route('lindung.panel.leads.reassignment', $lead) }}" class="mt-3 flex flex-col gap-3">
                            @csrf
                            <x-form.textarea name="reason" :label="__('lindung.panel.work.reason')" :rows="2" required />
                            <button class="self-start rounded-full border border-line px-4 py-2 text-xs font-medium transition hover:border-brand-400 hover:text-brand-700">{{ __('lindung.panel.work.send_request') }}</button>
                        </form>
                    </details>
                @endif
            </section>

            <section class="rounded-2xl border border-line bg-surface-raised p-5">
                <h2 class="font-semibold">{{ __('lindung.panel.leads.status') }}</h2>
                <form method="POST" action="{{ route('lindung.panel.leads.status', $lead) }}" class="mt-4 flex flex-col gap-3">
                    @csrf
                    <x-form.select name="status" :label="__('lindung.panel.work.change_status')" required>
                        @unless (in_array($lead->status, $statuses, true))
                            <option value="" selected disabled>{{ $lead->status->label() }}</option>
                        @endunless
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $lead->status->value) === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.textarea name="note" :label="__('lindung.panel.work.status_note')" :rows="2" />
                    <button class="self-start rounded-full border border-line px-4 py-2 text-sm font-medium transition hover:border-brand-400 hover:text-brand-700">{{ __('lindung.panel.work.save_status') }}</button>
                </form>
            </section>

            <section class="rounded-2xl border border-line bg-surface-raised p-5">
                <h2 class="font-semibold">{{ __('lindung.panel.leads.attribution') }}</h2>
                <dl class="mt-4 flex flex-col gap-3 text-sm">
                    <div><dt class="text-ink-muted">{{ __('lindung.panel.leads.source') }}</dt><dd class="font-medium">{{ $lead->source->label() }}</dd></div>
                    @foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'landing_page', 'referrer_url'] as $field)
                        @if ($lead->{$field})
                            <div><dt class="text-ink-muted">{{ $field }}</dt><dd class="font-medium">{{ $lead->{$field} }}</dd></div>
                        @endif
                    @endforeach
                </dl>
            </section>

            <section class="rounded-2xl border border-line bg-surface-raised p-5">
                <h2 class="font-semibold">{{ __('lindung.panel.leads.consents') }}</h2>
                <ul class="mt-4 flex flex-col gap-3 text-sm">
                    @foreach ($lead->consents->sortByDesc('accepted_at') as $consent)
                        <li class="flex items-start justify-between gap-3">
                            <span class="min-w-0">
                                <span class="block font-medium">{{ $consent->consent_type->label() }}</span>
                                <span class="block text-xs text-ink-muted">{{ __('lindung.panel.leads.consent_meta', ['version' => $consent->consent_version, 'date' => $consent->accepted_at->translatedFormat('j M Y, g:i A')]) }}</span>
                            </span>
                            <x-admin.status-pill :label="$consent->accepted ? __('lindung.panel.leads.consent_yes') : __('lindung.panel.leads.consent_no')" :tone="$consent->accepted ? 'emerald' : 'muted'" />
                        </li>
                    @endforeach
                </ul>
            </section>
        </aside>
    </div>
</x-layouts.lindung>
